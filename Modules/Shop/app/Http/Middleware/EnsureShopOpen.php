<?php

namespace Modules\Shop\Http\Middleware;

use App\Billing\Billing;
use Closure;
use Illuminate\Http\Request;
use Modules\Shop\Models\ShopSetting;
use Modules\Shop\Support\ShopTenancy;
use Symfony\Component\HttpFoundation\Response;

/** Storefront: when the shop's subscription has run out of balance, show "coming soon" until it is topped up. */
class EnsureShopOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        $company = ShopTenancy::company();
        $sub = $company ? Billing::settleSoon($company) : null;

        if ($sub?->isExpired()) {
            return response()->view('shop::frontend.paused', [
                'name'  => $company->name,
                'color' => '#' . ShopSetting::current()->brand()['primary'],
            ], 503);
        }

        return $next($request);
    }
}
