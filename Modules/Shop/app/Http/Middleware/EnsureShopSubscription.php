<?php

namespace Modules\Shop\Http\Middleware;

use App\Billing\Billing;
use Closure;
use Illuminate\Http\Request;
use Modules\Shop\Support\ShopTenancy;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shop back office: a plan must be chosen, and the prepaid subscription must still be running.
 * When it has run out the owner goes to the top-up page and staff see a short notice.
 * (Excluded from the subscription pages and logout, see routes/admin.php.)
 */
class EnsureShopSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $company = ShopTenancy::company();
        if (! $company) {
            return $next($request);
        }

        $sub = Billing::settleSoon($company);
        $owner = $request->user('shop')?->isOwner();

        if (! $sub) {
            return $owner
                ? redirect()->route('shop.admin.subscription.choose')
                : response()->view('shop::admin.theme_one.subscription.expired', ['reason' => 'no-plan'], 402);
        }

        if ($sub->isExpired()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your subscription has run out. Please top up to continue.'], 402);
            }

            return $owner
                ? redirect()->route('shop.admin.subscription.topup')
                : response()->view('shop::admin.theme_one.subscription.expired', ['reason' => 'expired'], 402);
        }

        return $next($request);
    }
}
