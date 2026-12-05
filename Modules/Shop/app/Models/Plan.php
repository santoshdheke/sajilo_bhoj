<?php

namespace Modules\Shop\Models;

use App\Models\Billing\Plan as BasePlan;
use App\Models\Company as BaseCompany;
use Illuminate\Database\Eloquent\Builder;

/** Shop plans only (company_type "shop"). Every plan has every shop section; plans differ in limits. */
class Plan extends BasePlan
{
    /** Plan highlighted as "Recommended" on the plan choice page. */
    public const RECOMMENDED = 'shop-business';

    protected static function booted(): void
    {
        static::addGlobalScope('shop', fn (Builder $q) => $q->where($q->qualifyColumn('company_type'), BaseCompany::TYPE_SHOP));
        static::creating(fn (self $plan) => $plan->company_type ??= BaseCompany::TYPE_SHOP);
    }
}
