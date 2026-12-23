<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A shopper. With a website account they sign in with a mobile number or an
 * email, or with Google / Facebook (then a password is optional). `is_manual` customers were added by staff with an
 * order: they have no password, so no sign-in, until they register themselves.
 * Admins can block an account; it is never deleted.
 */
class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'district',
        'area',
        'address',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'block_reason',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'blocked_at' => 'datetime',
            'password' => 'hashed',
            'is_manual' => 'boolean',
        ];
    }

    /** Fields the website may see about the signed-in customer. */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'district' => $this->district,
            'area' => $this->area,
            'address' => $this->address,
            'has_password' => $this->password !== null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function hasSocialLogin(): bool
    {
        return $this->google_id !== null || $this->facebook_id !== null;
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /** Block and sign out of every device. */
    public function block(?string $reason = null): void
    {
        $this->forceFill(['blocked_at' => now(), 'block_reason' => $reason])->save();
        $this->tokens()->delete();
    }

    public function unblock(): void
    {
        $this->forceFill(['blocked_at' => null, 'block_reason' => null])->save();
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('blocked_at');
    }

    public function scopeBlocked(Builder $query): void
    {
        $query->whereNotNull('blocked_at');
    }

    /** "Rahim Uddin" → "RU" */
    public function initials(): string
    {
        return str($this->name)->explode(' ')->filter()->take(2)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    }
}
