<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Money the shop spent, written by the super admin. */
class Expense extends Model
{
    protected $fillable = ['amount', 'category', 'spent_on', 'method', 'note'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'category' => ExpenseCategory::class,
            'spent_on' => 'date:Y-m-d',
            'method' => PaymentMethod::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Expense $expense): void {
            $expense->admin_id ??= auth('admin')->id();
        });
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
