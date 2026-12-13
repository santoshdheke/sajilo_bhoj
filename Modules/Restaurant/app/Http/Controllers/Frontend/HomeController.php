<?php

namespace Modules\Restaurant\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Modules\Restaurant\Models\FloorTable;
use Modules\Restaurant\Models\MenuCategory;
use Modules\Restaurant\Models\MenuItem;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\OrderItem;
use Modules\Restaurant\Models\TableBooking;
use Modules\Restaurant\Support\LocalTime;
use Modules\Restaurant\Support\OrderStatus;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $featuredItems = MenuItem::with('category')
            ->whereHas('category')
            ->where('is_available', true)
            ->inRandomOrder()
            ->limit(6)
            ->get();

        $categories = MenuCategory::where('is_active', true)
            ->withCount(['menuItems' => fn($q) => $q->where('is_available', true)])
            ->orderBy('sort_order')
            ->get();

        $topSelling = OrderItem::select('name', DB::raw('SUM(quantity) as qty'))
            ->whereHas('order', fn($q) => $q->where('status', 'served'))
            ->groupBy('name')
            ->orderByDesc('qty')
            ->first();

        $stats = [
            'menu_items'      => MenuItem::whereHas('category')->where('is_available', true)->count(),
            'tables_total'    => FloorTable::count(),
            'tables_occupied' => FloorTable::where('status', 'occupied')->count(),
            'today_bookings'  => TableBooking::whereDate('booking_date', LocalTime::today())
                                             ->whereIn('status', ['pending','confirmed'])->count(),
            'avg_bill'        => round(Order::where('status','served')->avg('grand_total') ?? 0, 2),
            'pending_orders'  => Order::whereNotIn('status', OrderStatus::CLOSED)->count(),
        ];

        $monthRevenue = Order::where('status', 'served')
            ->whereBetween('created_at', LocalTime::month())
            ->sum('grand_total');

        return view('restaurant::frontend.theme_one.home.index', compact(
            'featuredItems', 'categories', 'topSelling', 'stats', 'monthRevenue'
        ));
    }
}
