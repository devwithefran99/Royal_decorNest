<?php

namespace App\Models;

use App\Enums\TicketProblem;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** A customer's problem. It stays open until a staff member marks it solved; it is never deleted. */
class SupportTicket extends Model
{
    /** Open for longer than this is shown in red. */
    public const LATE_AFTER_DAYS = 2;

    protected $fillable = ['order_id', 'customer_name', 'customer_phone', 'problem', 'details', 'photos', 'assigned_to'];

    protected function casts(): array
    {
        return ['problem' => TicketProblem::class, 'photos' => 'array', 'solved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (SupportTicket $ticket): void {
            $ticket->customer_id = $ticket->order?->customer_id
                ?? ($ticket->customer_phone ? Customer::where('phone', $ticket->customer_phone)->value('id') : null);
        });

        static::creating(fn (SupportTicket $ticket) => $ticket->created_by ??= auth('admin')->id());

        static::created(function (SupportTicket $ticket): void {
            $ticket->number = 'T'.(1000 + $ticket->id);
            $ticket->saveQuietly();
        });
    }

    /** Bangla digits and "+88" are fine; saved like everywhere else. */
    public function setCustomerPhoneAttribute(?string $value): void
    {
        $this->attributes['customer_phone'] = Phone::normalize($value);
    }

    /** The other order must be looked up again. */
    public function setOrderIdAttribute(mixed $value): void
    {
        $this->attributes['order_id'] = $value ?: null;
        $this->unsetRelation('order');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(SupportTicketNote::class)->oldest('id');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('solved_at');
    }

    public function isOpen(): bool
    {
        return $this->solved_at === null;
    }

    public function isLate(): bool
    {
        return $this->isOpen() && $this->created_at->lt(now()->subDays(self::LATE_AFTER_DAYS));
    }

    public function addNote(string $text): void
    {
        $this->write(SupportTicketNote::NOTE, $text);
    }

    public function solve(string $text): void
    {
        $this->move(open: false, type: SupportTicketNote::SOLVED, text: $text);
    }

    public function reopen(?string $text = null): void
    {
        $this->move(open: true, type: SupportTicketNote::REOPENED, text: $text);
    }

    /** Does nothing when someone else was first. */
    private function move(bool $open, string $type, ?string $text): void
    {
        DB::transaction(function () use ($open, $type, $text): void {
            $fresh = self::lockForUpdate()->findOrFail($this->id);

            if ($fresh->isOpen() !== $open) {
                $this->forceFill(['solved_at' => $open ? null : now()])->save();
                $this->write($type, $text);
            }
        });

        $this->refresh();
    }

    private function write(string $type, ?string $text): void
    {
        $this->notes()->create(['type' => $type, 'text' => filled($text) ? trim($text) : null, 'admin_id' => auth('admin')->id()]);
        $this->unsetRelation('notes');
    }
}
