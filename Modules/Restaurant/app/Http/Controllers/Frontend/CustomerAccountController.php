<?php

namespace Modules\Restaurant\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Restaurant\Models\Customer;
use Modules\Restaurant\Models\FloorTable;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\TableBooking;
use Modules\Restaurant\Support\LocalTime;

/**
 * The website customer's account: overview, orders, table bookings, profile and password.
 * All pages share account/layout (profile header + sidebar).
 */
class CustomerAccountController extends Controller
{
    /** Kitchen statuses an order is still "on its way" in. */
    private const ACTIVE = ['pending', 'confirmed', 'preparing', 'ready'];

    public function index(): View
    {
        $customer = $this->customer();
        $orders   = $customer->orders();

        return view('restaurant::frontend.theme_one.account.index', [
            'customer'     => $customer,
            'stats'        => [
                'orders' => (clone $orders)->count(),
                'spent'  => (float) (clone $orders)->where('status', 'served')->sum('grand_total'),
                'active' => (clone $orders)->whereIn('status', self::ACTIVE)->count(),
                'points' => (int) $customer->loyalty_points,
            ],
            'activeOrders' => (clone $orders)->with('items')->whereIn('status', self::ACTIVE)->latest()->limit(3)->get(),
            'recentOrders' => (clone $orders)->with('items')->latest()->limit(4)->get(),
            'nextBooking'  => $this->bookingQuery($customer)->whereDate('booking_date', '>=', LocalTime::today())
                ->where('status', '!=', 'cancelled')->orderBy('booking_date')->orderBy('booking_time')->first(),
        ]);
    }

    public function orders(Request $request): View
    {
        $customer = $this->customer();
        $filter   = in_array($request->query('status'), ['active', 'served', 'cancelled'], true) ? $request->query('status') : 'all';

        $query = $customer->orders()->with('items')->latest();
        match ($filter) {
            'active'    => $query->whereIn('status', self::ACTIVE),
            'served'    => $query->where('status', 'served'),
            'cancelled' => $query->where('status', 'cancelled'),
            default     => null,
        };

        return view('restaurant::frontend.theme_one.account.orders', [
            'customer' => $customer,
            'orders'   => $query->paginate(8)->withQueryString(),
            'filter'   => $filter,
            'counts'   => [
                'all'       => $customer->orders()->count(),
                'active'    => $customer->orders()->whereIn('status', self::ACTIVE)->count(),
                'served'    => $customer->orders()->where('status', 'served')->count(),
                'cancelled' => $customer->orders()->where('status', 'cancelled')->count(),
            ],
        ]);
    }

    public function show(Order $order): View
    {
        abort_unless($order->customer_id === Auth::guard('customer')->id(), 403);

        $order->load(['items', 'table']);

        return view('restaurant::frontend.theme_one.account.order', [
            'customer' => $this->customer(),
            'order'    => $order,
        ]);
    }

    public function bookings(): View
    {
        $customer = $this->customer();
        $all      = $this->bookingQuery($customer)->with('floorTable.room')->orderByDesc('booking_date')->orderByDesc('booking_time')->limit(50)->get();
        [$upcoming, $past] = $all->partition(fn ($b) => $b->booking_date->toDateString() >= LocalTime::today() && $b->status !== 'cancelled');

        return view('restaurant::frontend.theme_one.account.bookings', [
            'customer' => $customer,
            'upcoming' => $upcoming->sortBy(fn ($b) => $b->booking_date->format('Y-m-d') . ' ' . $b->booking_time)->values(),
            'past'     => $past->values(),
        ]);
    }

    public function profile(): View
    {
        return view('restaurant::frontend.theme_one.account.profile', ['customer' => $this->customer()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $customer = $this->customer();

        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => ['required', 'email', 'max:255',
                Rule::unique('restaurant.customers', 'email')->where('company_id', $customer->company_id)->ignore($customer->id)],
            'phone'   => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
        ], ['email.unique' => 'Another account already uses this email.']);

        $customer->update($data);

        return redirect()->route('frontend.account.profile')->with('account_status', 'Your profile has been updated.');
    }

    public function password(): View
    {
        return view('restaurant::frontend.theme_one.account.password', ['customer' => $this->customer()]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $customer = $this->customer();

        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed|different:current_password',
        ], ['password.different' => 'Choose a password different from your current one.']);

        if (! Hash::check($request->current_password, $customer->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not correct.']);
        }

        $customer->update(['password' => Hash::make($request->password)]);

        return redirect()->route('frontend.account.password')->with('account_status', 'Your password has been changed.');
    }

    private function customer(): Customer
    {
        return Auth::guard('customer')->user();
    }

    /** Bookings made with this customer's email or phone, at this restaurant's tables only. */
    private function bookingQuery(Customer $customer)
    {
        return TableBooking::whereIn('table_id', FloorTable::select('id'))
            ->where(function ($q) use ($customer) {
                $q->where('email', $customer->email);
                if ($customer->phone) {
                    $q->orWhere('phone', $customer->phone);
                }
            });
    }
}
