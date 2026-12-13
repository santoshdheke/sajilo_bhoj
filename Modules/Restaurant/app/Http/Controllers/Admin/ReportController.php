<?php

namespace Modules\Restaurant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Restaurant\Models\MenuCategory;
use Modules\Restaurant\Models\MenuItem;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\OrderItem;
use Modules\Restaurant\Models\TableBooking;
use Modules\Restaurant\Support\LocalTime;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index()
    {
        $month = LocalTime::month();   // UTC range of the local month

        // ── Top stats ───────────────────────────────────────────
        $monthRevenue  = Order::where('status', 'served')
                              ->whereBetween('created_at', $month)
                              ->sum('grand_total');

        $todayRevenue  = Order::where('status', 'served')
                              ->whereBetween('created_at', LocalTime::day())
                              ->sum('grand_total');

        $totalOrders   = Order::where('status', 'served')
                              ->whereBetween('created_at', $month)
                              ->count();

        $avgOrderValue = $totalOrders > 0 ? round($monthRevenue / $totalOrders, 2) : 0;

        $totalBookings = TableBooking::whereBetween('created_at', $month)
                                     ->count();

        // ── Daily revenue for last 14 days ──────────────────────
        $dailyRevenue = LocalTime::dailyRevenue(14);
        $chartDays    = $dailyRevenue->keys();
        $chartRevenue = $dailyRevenue->values();
        $chartLabels  = $chartDays->map(fn($d) => Carbon::parse($d)->format('d M'));

        // ── Category performance ─────────────────────────────────
        $categoryStats = MenuCategory::withCount('menuItems')
            ->with('menuItems')
            ->get()
            ->map(function ($cat) use ($month) {
                $revenue = (float) OrderItem::whereIn('name', $cat->menuItems->pluck('name'))
                    ->whereHas('order', fn($q) => $q->where('status', 'served')
                        ->whereBetween('created_at', $month))
                    ->sum(DB::raw('quantity * price'));

                $orders = OrderItem::whereIn('name', $cat->menuItems->pluck('name'))
                    ->whereHas('order', fn($q) => $q->where('status', 'served')
                        ->whereBetween('created_at', $month))
                    ->sum('quantity');

                return (object)[
                    'name'    => $cat->name,
                    'items'   => $cat->menu_items_count,
                    'revenue' => $revenue,
                    'orders'  => $orders,
                ];
            })->sortByDesc('revenue')->values();

        // ── Top menu items ───────────────────────────────────────
        $topItems = OrderItem::select('name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(quantity*price) as revenue'))
            ->whereHas('order', fn($q) => $q->where('status', 'served')
                ->whereBetween('created_at', $month))
            ->groupBy('name')
            ->orderByDesc('qty')
            ->limit(8)
            ->get();

        // ── Order type breakdown ─────────────────────────────────
        $orderTypes = Order::where('status', 'served')
            ->whereBetween('created_at', $month)
            ->selectRaw('order_type, COUNT(*) as cnt, SUM(grand_total) as revenue')
            ->groupBy('order_type')
            ->get();

        return view('restaurant::admin.theme_one.report.index', compact(
            'monthRevenue', 'todayRevenue', 'totalOrders', 'avgOrderValue',
            'totalBookings', 'chartLabels', 'chartRevenue',
            'categoryStats', 'topItems', 'orderTypes'
        ));
    }
}
