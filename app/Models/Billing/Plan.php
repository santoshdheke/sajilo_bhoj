<?php

namespace App\Models\Billing;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A SajiloBhoj subscription plan (common database). Each plan belongs to one company type
 * (restaurant / shop); modules extend this model with a scope for their own plans.
 */
class Plan extends Model
{
    protected $connection = 'mysql';

    protected $table = 'plans';

    protected $fillable = [
        'company_type', 'name', 'slug', 'icon', 'color', 'monthly_price', 'trial_days',
        'item_limit', 'staff_limit', 'customer_limit', 'features',
        'sort_order', 'is_active',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'is_active'     => 'boolean',
        'features'      => 'array',
    ];

    /** Plans offered to this company type. */
    public function scopeForType(Builder $query, string $type): Builder
    {
        return $query->where($query->qualifyColumn('company_type'), $type);
    }

    /** Does this plan include a feature? (null features = everything) */
    public function hasFeature(string $feature): bool
    {
        return $this->features === null || in_array($feature, $this->features, true);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    /** Monthly price spread over 30 days × 24 hours. */
    public function hourlyRate(): float
    {
        return round(((float) $this->monthly_price) / (30 * 24), 4);
    }

    public static function forCompany(Company $company): Builder
    {
        return static::query()->forType($company->company_type);
    }
}
