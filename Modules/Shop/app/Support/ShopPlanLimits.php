<?php

namespace Modules\Shop\Support;

use App\Billing\Billing;
use Modules\Shop\Models\Company;
use Modules\Shop\Models\Customer;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\User;

/** Plan limits for a shop: products, staff accounts and customers (null = unlimited). */
class ShopPlanLimits
{
    /** key => [plan column, label] */
    public const RESOURCES = [
        'products'  => ['item_limit', 'products'],
        'staff'     => ['staff_limit', 'staff accounts'],
        'customers' => ['customer_limit', 'customers'],
    ];

    public static function limit(?Company $company, string $key): ?int
    {
        $plan = $company ? Billing::current($company)?->plan : null;
        $value = $plan?->{self::RESOURCES[$key][0]};

        return $value === null ? null : (int) $value;
    }

    public static function used(?Company $company, string $key): int
    {
        if (! $company) {
            return 0;
        }

        return match ($key) {
            'products'  => Product::where('company_id', $company->id)->count(),
            'staff'     => User::where('company_id', $company->id)->where('role', '!=', User::ROLE_OWNER)->count(),
            'customers' => Customer::where('company_id', $company->id)->count(),
        };
    }

    public static function canAdd(?Company $company, string $key): bool
    {
        $limit = self::limit($company, $key);

        return $limit === null || self::used($company, $key) < $limit;
    }

    public static function message(?Company $company, string $key): string
    {
        $plan = $company ? Billing::current($company)?->plan : null;

        return "Your {$plan?->name} plan allows " . number_format((int) self::limit($company, $key)) . ' ' . self::RESOURCES[$key][1]
            . '. Upgrade your plan on Balance & Subscription to add more.';
    }
}
