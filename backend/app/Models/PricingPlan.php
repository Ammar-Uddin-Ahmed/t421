<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * F-098: plan tiers (individual, family, school). Structure only: prices are the owner's decision, so a plan has no
 * price until one is set, and a plan without a price can never be switched on.
 */
class PricingPlan extends Model
{
    public const PERIODS = ['month', 'year', 'once'];

    protected $fillable = ['name_en', 'name_ar', 'seats', 'billing_period', 'price', 'is_active', 'notes'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean', 'seats' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (PricingPlan $plan): void {
            if ($plan->is_active && $plan->price === null) {
                throw ValidationException::withMessages(['is_active' => __('Set a price before switching this plan on.')]);
            }
        });
    }

    public function name(): string
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en;
    }
}
