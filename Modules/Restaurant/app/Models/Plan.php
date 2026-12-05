<?php

namespace Modules\Restaurant\Models;

use App\Models\Billing\Plan as BasePlan;
use App\Models\Company as BaseCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Restaurant plans only (company_type "restaurant"); features are admin sections (Role::PERMISSIONS keys). */
class Plan extends BasePlan
{
    /** Sections every plan has: you always need a dashboard, your staff and your website settings. */
    public const CORE = ['dashboard.view', 'users.manage', 'settings.manage'];

    /** Plan highlighted as "Recommended" on the plan choice page. */
    public const RECOMMENDED = 'professional';

    /** Plan features that aren't admin sections (key => label on the plan card). */
    public const EXTRA_FEATURES = ['website' => 'Restaurant website, online ordering & QR menu'];

    protected static function booted(): void
    {
        static::addGlobalScope('restaurant', fn (Builder $q) => $q->where($q->qualifyColumn('company_type'), BaseCompany::TYPE_RESTAURANT));
        static::creating(fn (self $plan) => $plan->company_type ??= BaseCompany::TYPE_RESTAURANT);
    }

    /** Does this plan unlock an admin section (a Role::PERMISSIONS key)? */
    public function hasFeature(string $feature): bool
    {
        return in_array($feature, self::CORE, true) || parent::hasFeature($feature);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }
}
