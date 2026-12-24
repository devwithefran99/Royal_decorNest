<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A place we sell: a Facebook page, the shop, or the website. */
class SalesChannel extends Model
{
    public const PAGE = 'page';

    public const SHOP = 'shop';

    public const WEBSITE = 'website';

    protected $fillable = ['name', 'type', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function isShop(): bool
    {
        return $this->type === self::SHOP;
    }

    /** Where website orders go. With several brand websites, choose the channel here. */
    public static function website(): self
    {
        return self::where('type', self::WEBSITE)->oldest('id')->firstOrFail();
    }

    /** Channels staff can enter orders for; website orders come in by themselves. */
    public function scopeForStaff(Builder $query): void
    {
        $query->where('is_active', true)->where('type', '!=', self::WEBSITE);
    }
}
