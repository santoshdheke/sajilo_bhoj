<?php

namespace Modules\Restaurant\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Restaurant\Models\MenuCategory;
use Modules\Restaurant\Models\MenuItem;
use Modules\Restaurant\Models\Setting;
use Modules\Restaurant\Support\Money;
use Modules\Restaurant\Support\Tenancy;

/** The branch's menu: active categories with their available dishes. */
class MenuController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = MenuCategory::where('is_active', true)
            ->with(['menuItems' => fn ($q) => $q->where('is_available', true)])
            ->orderBy('sort_order')->orderBy('name')
            ->get()
            ->map(function (MenuCategory $c) {
                // Full URL so the app can load it; dishes show their category's photo.
                $image = $c->imageUrl() ? url($c->imageUrl()) : null;

                return [
                'id'          => $c->id,
                'name'        => $c->name,
                'description' => $c->description,
                'image'       => $image,
                'items'       => $c->menuItems->map(fn (MenuItem $i) => [
                    'id'               => $i->id,
                    'name'             => $i->name,
                    'description'      => $i->description,
                    'price'            => (float) $i->price,
                    'preparation_time' => $i->preparation_time,
                    'image'            => $image,
                ])->values(),
                ];
            })
            ->filter(fn ($c) => $c['items']->isNotEmpty())
            ->values();

        $company  = Tenancy::company();
        $currency = ($company ? Setting::getValue($company->id, 'currency') : null) ?: 'NPR';

        return response()->json([
            'data' => [
                'currency'        => $currency,
                'currency_symbol' => Money::symbol($currency),
                'categories'      => $categories,
            ],
        ]);
    }
}
