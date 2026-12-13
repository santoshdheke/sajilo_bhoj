@extends('restaurant::frontend.theme_one.account.layout')
@use('Modules\Restaurant\Support\AccountUi', 'UI')

@section('account')
<style>
    .od-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
    .od-tab { display: inline-flex; align-items: center; gap: 7px; padding: 7px 14px; border-radius: 999px; font-size: .86rem; font-weight: 700; text-decoration: none;
              color: var(--sb-text); background: var(--sb-green-pale); transition: .15s; }
    .od-tab span { font-size: .72rem; padding: 1px 7px; border-radius: 999px; background: #fff; }
    .od-tab:hover { color: var(--sb-green-dark); background: color-mix(in srgb, var(--primary) 14%, white); }
    .od-tab.active { color: #fff; background: linear-gradient(135deg, var(--primary), var(--sb-green-dark)); }
    .od-tab.active span { color: var(--sb-green-dark); }
    .ac-order .items { color: var(--sb-muted); font-size: .82rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 420px; }
</style>

<div class="ac-card">
    <div class="ac-card-head">
        <h2><i class="bi bi-receipt"></i>My Orders</h2>
        <div class="od-tabs">
            @foreach (['all' => 'All', 'active' => 'On the way', 'served' => 'Served', 'cancelled' => 'Cancelled'] as $key => $label)
                <a href="{{ route('frontend.account.orders', $key === 'all' ? [] : ['status' => $key]) }}" class="od-tab {{ $filter === $key ? 'active' : '' }}">{{ $label }}<span>{{ $counts[$key] }}</span></a>
            @endforeach
        </div>
    </div>
    <div class="ac-card-body py-2">
        @forelse ($orders as $order)
            @php [$label, $cls, $icon] = UI::status($order->status); @endphp
            <a href="{{ route('frontend.account.order', $order) }}" class="ac-order">
                <span class="ic"><i class="bi {{ $order->order_type === 'delivery' ? 'bi-scooter' : ($order->order_type === 'takeaway' ? 'bi-bag' : 'bi-cup-hot') }}"></i></span>
                <div style="min-width:0;">
                    <div class="t">{{ $order->order_no }}</div>
                    <div class="m">{{ \Modules\Restaurant\Support\LocalTime::format($order->created_at) }} · {{ $order->order_type_label }}</div>
                    <div class="items">{{ $order->items->map(fn ($i) => $i->quantity . '× ' . $i->name)->implode(', ') }}</div>
                </div>
                <div class="r"><span class="amt">{{ UI::money($order->grand_total, $currencySymbol ?? null) }}</span><span class="st {{ $cls }}"><i class="bi {{ $icon }}"></i>{{ $label }}</span></div>
            </a>
        @empty
            <div class="ac-empty">
                <i class="bi bi-receipt"></i>
                {{ $filter === 'all' ? "You haven't placed any orders yet." : 'No orders here.' }}
                @if ($filter === 'all')<div class="mt-3"><a href="{{ route('frontend.menu.index') }}" class="ac-btn"><i class="bi bi-book"></i>Browse the menu</a></div>@endif
            </div>
        @endforelse

        @if ($orders->hasPages())
            <div class="pt-3 pb-2">{{ $orders->links() }}</div>
        @endif
    </div>
</div>
@endsection
