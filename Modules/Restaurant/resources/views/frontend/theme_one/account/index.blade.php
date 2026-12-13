@extends('restaurant::frontend.theme_one.account.layout')
@use('Modules\Restaurant\Support\AccountUi', 'UI')

@section('account')
<style>
    .ov-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
    .ov-stat { padding: 16px; display: flex; align-items: center; gap: 12px; }
    .ov-stat .ic { width: 48px; height: 48px; border-radius: 14px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;
                   color: var(--primary); background: var(--sb-green-pale); }
    .ov-stat small { display: block; color: var(--sb-muted); font-size: .8rem; }
    .ov-stat b { font-size: 1.25rem; color: var(--sb-green-dark); white-space: nowrap; }
    .ov-track { padding: 14px 0; border-bottom: 1px solid var(--sb-border); }
    .ov-track:last-child { border-bottom: 0; }
    .ov-steps { display: flex; margin-top: 14px; }
    .ov-step { flex: 1; text-align: center; position: relative; font-size: .74rem; color: var(--sb-muted); font-weight: 600; }
    .ov-step::before { content: ''; position: absolute; top: 15px; left: -50%; width: 100%; height: 3px; background: var(--sb-border); z-index: 0; }
    .ov-step:first-child::before { display: none; }
    .ov-step .dot { position: relative; z-index: 1; width: 32px; height: 32px; margin: 0 auto 6px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
                    background: #fff; border: 2px solid var(--sb-border); color: var(--sb-muted); font-size: .9rem; }
    .ov-step.done { color: var(--sb-green-dark); }
    .ov-step.done::before { background: var(--primary); }
    .ov-step.done .dot { background: var(--primary); border-color: var(--primary); color: #fff; }
    .ov-step.now .dot { box-shadow: 0 0 0 5px color-mix(in srgb, var(--primary) 18%, transparent); }
    .ov-booking { display: flex; align-items: center; gap: 16px; padding: 18px 22px; }
    .ov-date { width: 64px; flex-shrink: 0; text-align: center; border-radius: 16px; overflow: hidden; border: 1px solid var(--sb-border); }
    .ov-date span { display: block; padding: 3px 0; font-size: .72rem; font-weight: 800; text-transform: uppercase; color: #fff; background: var(--primary); }
    .ov-date b { display: block; font-size: 1.5rem; padding: 4px 0; color: var(--sb-green-dark); }
    .ov-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .ov-action { display: flex; align-items: center; gap: 14px; padding: 18px; text-decoration: none; color: inherit; transition: .15s; }
    .ov-action:hover { transform: translateY(-2px); color: inherit; box-shadow: 0 18px 40px color-mix(in srgb, var(--primary) 14%, transparent); }
    .ov-action .ic { width: 52px; height: 52px; border-radius: 16px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: #fff;
                     background: linear-gradient(135deg, var(--primary), var(--sb-green-dark)); }
    .ov-action b { display: block; color: var(--sb-text); }
    .ov-action small { color: var(--sb-muted); }
    @media (max-width: 991px) { .ov-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575px) { .ov-actions { grid-template-columns: 1fr; } .ov-step { font-size: .66rem; } }
</style>

<div class="ov-stats">
    <div class="ac-card ov-stat"><span class="ic"><i class="bi bi-bag-check"></i></span><div><small>Total orders</small><b>{{ number_format($stats['orders']) }}</b></div></div>
    <div class="ac-card ov-stat"><span class="ic"><i class="bi bi-wallet2"></i></span><div><small>Total spent</small><b>{{ UI::money($stats['spent'], $currencySymbol ?? null) }}</b></div></div>
    <div class="ac-card ov-stat"><span class="ic"><i class="bi bi-fire"></i></span><div><small>On the way</small><b>{{ number_format($stats['active']) }}</b></div></div>
    <div class="ac-card ov-stat"><span class="ic"><i class="bi bi-star"></i></span><div><small>Loyalty points</small><b>{{ number_format($stats['points']) }}</b></div></div>
</div>

@if ($activeOrders->isNotEmpty())
<div class="ac-card mb-4">
    <div class="ac-card-head"><h2><i class="bi bi-broadcast"></i>Live orders</h2><a href="{{ route('frontend.account.orders', ['status' => 'active']) }}">See all <i class="bi bi-arrow-right"></i></a></div>
    <div class="ac-card-body pt-1">
        @foreach ($activeOrders as $order)
            @php $at = array_search($order->status, UI::STEPS, true); @endphp
            <div class="ov-track">
                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <a href="{{ route('frontend.account.order', $order) }}" class="fw-bold text-decoration-none" style="color: var(--sb-text);">{{ $order->order_no }}</a>
                    <span class="text-muted small">{{ $order->order_type_label }} · {{ $order->items->sum('quantity') }} item(s) · {{ $order->created_at->diffForHumans() }}</span>
                </div>
                <div class="ov-steps">
                    @foreach (UI::STEPS as $i => $step)
                        @php [$label, , $icon] = UI::status($step); @endphp
                        <div class="ov-step {{ $i <= $at ? 'done' : '' }} {{ $i === $at ? 'now' : '' }}">
                            <span class="dot"><i class="bi {{ $icon }}"></i></span>{{ $label }}
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="row g-4 mb-4">
    <div class="col-xl-7">
        <div class="ac-card h-100">
            <div class="ac-card-head"><h2><i class="bi bi-clock-history"></i>Recent orders</h2>@if ($recentOrders->isNotEmpty())<a href="{{ route('frontend.account.orders') }}">View all <i class="bi bi-arrow-right"></i></a>@endif</div>
            <div class="ac-card-body py-2">
                @forelse ($recentOrders as $order)
                    @php [$label, $cls, $icon] = UI::status($order->status); @endphp
                    <a href="{{ route('frontend.account.order', $order) }}" class="ac-order">
                        <span class="ic"><i class="bi bi-receipt"></i></span>
                        <div style="min-width:0;">
                            <div class="t">{{ $order->order_no }}</div>
                            <div class="m">{{ \Modules\Restaurant\Support\LocalTime::format($order->created_at, 'd M Y') }} · {{ $order->items->sum('quantity') }} item(s)</div>
                        </div>
                        <div class="r"><span class="amt">{{ UI::money($order->grand_total, $currencySymbol ?? null) }}</span><span class="st {{ $cls }}"><i class="bi {{ $icon }}"></i>{{ $label }}</span></div>
                    </a>
                @empty
                    <div class="ac-empty"><i class="bi bi-bag-heart"></i>No orders yet — your favourites are waiting.
                        <div class="mt-3"><a href="{{ route('frontend.menu.index') }}" class="ac-btn"><i class="bi bi-book"></i>Browse the menu</a></div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="ac-card mb-4">
            <div class="ac-card-head"><h2><i class="bi bi-calendar-event"></i>Next booking</h2><a href="{{ route('frontend.account.bookings') }}">All bookings</a></div>
            @if ($nextBooking)
                <div class="ov-booking">
                    <div class="ov-date"><span>{{ $nextBooking->booking_date->format('M') }}</span><b>{{ $nextBooking->booking_date->format('d') }}</b></div>
                    <div>
                        <div class="fw-bold" style="color: var(--sb-text);">{{ $nextBooking->booking_date->format('l') }}, {{ $nextBooking->time_formatted }}</div>
                        <div class="text-muted small">{{ $nextBooking->floorTable?->table_no }} · {{ $nextBooking->party_size }} {{ \Illuminate\Support\Str::plural('guest', $nextBooking->party_size) }}</div>
                        <span class="st {{ $nextBooking->status === 'confirmed' ? 'st-served' : 'st-pending' }} mt-2">{{ ucfirst($nextBooking->status) }}</span>
                    </div>
                </div>
            @else
                <div class="ac-empty py-4"><i class="bi bi-calendar-plus"></i>No upcoming bookings.</div>
            @endif
        </div>
        <div class="ov-actions">
            <a href="{{ route('frontend.menu.index') }}" class="ac-card ov-action"><span class="ic"><i class="bi bi-basket2"></i></span><div><b>Order food</b><small>Browse the menu</small></div></a>
            <a href="{{ route('frontend.table.index') }}" class="ac-card ov-action"><span class="ic"><i class="bi bi-calendar-plus"></i></span><div><b>Book a table</b><small>Reserve your spot</small></div></a>
        </div>
    </div>
</div>
@endsection
