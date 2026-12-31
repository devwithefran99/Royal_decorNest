<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One payment from Steadfast to the shop. Written only by CourierPayments. */
class CourierPayment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['made_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
