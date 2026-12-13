<?php

namespace Modules\Restaurant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Restaurant\Models\Customer;
use Modules\Restaurant\Models\FloorTable;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\OrderItem;
use Modules\Restaurant\Models\TableBooking;
use Modules\Restaurant\Support\LocalTime;
use Modules\Restaurant\Support\OrderStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = LocalTime::day();   // UTC range of the local day
        $month = LocalTime::month();
        $now   = LocalTime::now();

        $todaySales     = Order::where('status', 'served')->whereBetween('created_at', $today)->sum('grand_total');
        $ordersToday    = Order::whereBetween('created_at', $today)->count();
        $tablesTotal    = FloorTable::count();
        $tablesOccupied = FloorTable::where('status', 'occupied')->count();
        $kitchenPending = Order::whereNotIn('status', OrderStatus::CLOSED)->count();

        $recentOrders = Order::with('table')->latest()->limit(5)->get();

        $topItems = OrderItem::select('name', DB::raw('SUM(quantity) as qty'))
            ->whereHas('order', fn ($q) => $q->where('status', 'served'))
            ->groupBy('name')
            ->orderByDesc('qty')
            ->limit(4)
            ->get();

        $monthRevenue = Order::where('status', 'served')
            ->whereBetween('created_at', $month)
            ->sum('grand_total');

        $avgBill = round(Order::where('status', 'served')->avg('grand_total') ?? 0, 2);

        $newCustomers = Customer::whereBetween('created_at', $month)
            ->count();

        $avgDailyRevenue = $now->day > 0 ? $monthRevenue / $now->day : 0;
        $goalPct = $avgDailyRevenue > 0 ? min(100, (int) round(($todaySales / $avgDailyRevenue) * 100)) : 0;

        // Last 7 days revenue, scaled to bar heights for the mini chart
        $dailyRevenue = LocalTime::dailyRevenue(7);
        $maxRevenue   = max(1.0, (float) $dailyRevenue->max());
        $chartBars    = $dailyRevenue->map(fn (float $total, string $d) => [
            'label' => Carbon::parse($d)->format('D'),
            'total' => $total,
            'pct'   => max(6, (int) round($total / $maxRevenue * 100)),
        ])->values();
        $weekTotal = (float) $chartBars->sum('total');

        // Live orders: today's orders that are still in play (newest first) + per-status counts
        $todayOrders = Order::with(['table', 'items'])
            ->whereBetween('created_at', $today)
            ->where('status', '!=', 'cancelled')
            ->latest()
            ->get();
        $liveOrders  = $todayOrders->take(8);
        $statuses    = collect(OrderStatus::all())->where('slug', '!=', 'cancelled')->values();
        $orderCounts = $statuses->mapWithKeys(fn ($st) => [$st['slug'] => $todayOrders->where('status', $st['slug'])->count()])
            ->prepend($todayOrders->count(), 'all');

        // Floor plan
        $floorTables = FloorTable::with('room')->withCount('chairs')->orderBy('room_id')->orderBy('id')->get();

        // Reservations still to come today
        $reservations = TableBooking::with('floorTable.room')
            ->whereDate('booking_date', LocalTime::today())
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('booking_time', '>=', $now->copy()->subHour()->format('H:i:s'))
            ->orderBy('booking_time')
            ->limit(5)
            ->get();

        // Top sellers today (with a menu photo when available)
        $topToday = OrderItem::with('menuItem.category')
            ->select('menu_item_id', 'name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(subtotal) as revenue'))
            ->whereHas('order', fn ($q) => $q->whereBetween('created_at', $today)->where('status', '!=', 'cancelled'))
            ->groupBy('menu_item_id', 'name')
            ->orderByDesc('qty')
            ->limit(3)
            ->get();

        // Newest customers with their order count and total spent
        $customers = Customer::withCount('orders')
            ->withSum(['orders as spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'grand_total')
            ->latest()
            ->limit(6)
            ->get();
        $customersTotal = Customer::count();

        $capacityPct = $tablesTotal > 0 ? (int) round($tablesOccupied / $tablesTotal * 100) : 0;

        return view('restaurant::admin.theme_one.dashboard.index', compact(
            'todaySales', 'ordersToday', 'tablesTotal', 'tablesOccupied', 'kitchenPending',
            'recentOrders', 'topItems', 'monthRevenue', 'avgBill', 'newCustomers',
            'goalPct', 'chartBars', 'weekTotal', 'liveOrders', 'orderCounts', 'statuses',
            'floorTables', 'reservations', 'topToday', 'capacityPct', 'customers', 'customersTotal'
        ));
    }
}
