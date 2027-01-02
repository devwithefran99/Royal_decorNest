<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A review a customer wrote on a product's page. It is pending until staff approve it. */
class Review extends Model
{
    public const MAX_PHOTOS = 3;

    protected $fillable = ['product_id', 'status', 'name', 'rating', 'comment', 'photos'];

    protected function casts(): array
    {
        return ['status' => ReviewStatus::class, 'rating' => 'integer', 'photos' => 'array'];
    }

    protected static function booted(): void
    {
        // Photos no review uses any more
        static::updated(function (Review $review): void {
            Storage::disk('public')->delete(array_values(array_diff($review->getOriginal('photos') ?? [], $review->photos ?? [])));
        });
        static::deleted(fn (Review $review) => Storage::disk('public')->delete($review->photos ?? []));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', ReviewStatus::Pending);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', ReviewStatus::Approved);
    }

    /** What everyone may see. @return array<string, mixed> */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            ...$this->only(['name', 'rating', 'comment']),
            'photos' => array_map(fn (string $path): string => "/storage/{$path}", array_values($this->photos ?? [])),
            'date' => $this->created_at->toIso8601String(),
        ];
    }
}
