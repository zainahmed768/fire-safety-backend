<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function calculateDiscount(float $subtotal): float
    {
        if ($this->type === 'percentage') {
            return $subtotal * ($this->discount / 100);
        }

        if ($this->type === 'fixed') {
            return min($this->discount, $subtotal); // Ensure the discount doesn't exceed the subtotal
        }

        return 0; // Default to no discount if type is unknown
    }

    /**
     * Scope a query to only include active promo codes.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', 1)
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->whereColumn('used_count', '<', 'usage_limit'); // Ensure usage limit isn't exceeded
    }

    /**
     * Scope a query to match a specific promo code.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $code
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCode(Builder $query, string $code): Builder
    {
        return $query->where('code', $code);
    }
}
