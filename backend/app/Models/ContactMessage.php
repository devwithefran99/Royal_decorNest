<?php

namespace App\Models;

use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message from the website's Contact page.
 * Status moves New → Read (opened in admin) → Replied (marked by an admin).
 */
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    public const NEW = 'new';

    public const READ = 'read';

    public const REPLIED = 'replied';

    public const STATUSES = [
        self::NEW => 'New',
        self::READ => 'Read',
        self::REPLIED => 'Replied',
    ];

    protected $fillable = [
        'customer_id',
        'name',
        'phone',
        'email',
        'message',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'read_by');
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'replied_by');
    }

    public function scopeUnread(Builder $query): void
    {
        $query->where('status', self::NEW);
    }

    public function isNew(): bool
    {
        return $this->status === self::NEW;
    }

    public function isReplied(): bool
    {
        return $this->status === self::REPLIED;
    }

    /** First time an admin opens it. */
    public function markRead(?int $adminId): void
    {
        if (! $this->isNew()) {
            return;
        }

        $this->forceFill(['status' => self::READ, 'read_at' => now(), 'read_by' => $adminId])->save();
    }

    public function markReplied(?int $adminId): void
    {
        $this->forceFill([
            'status' => self::REPLIED,
            'replied_at' => now(),
            'replied_by' => $adminId,
            'read_at' => $this->read_at ?? now(),
            'read_by' => $this->read_by ?? $adminId,
        ])->save();
    }

    /** Back to the inbox, e.g. to deal with it later. */
    public function markNew(): void
    {
        $this->forceFill(['status' => self::NEW, 'read_at' => null, 'read_by' => null, 'replied_at' => null, 'replied_by' => null])->save();
    }
}
