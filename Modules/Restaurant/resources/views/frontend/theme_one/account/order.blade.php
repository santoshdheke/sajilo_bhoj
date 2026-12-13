@extends('restaurant::frontend.theme_one.account.layout')
@use('Modules\Restaurant\Support\AccountUi', 'UI')

@section('account')
@php
    [$label, $cls, $icon] = UI::status($order->status);
    $at  = array_search($order->status, UI::STEPS, true);
    $cur = $currencySymbol ?? null;
@endphp
<style>
    .or-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 14px; color: var(--primary); font-weight: 700; text-decoration: none; font-size: .92rem; }
    .or-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; flex-wrap: wrap; }
    .or-top small { color: var(--sb-muted); }
    .or-top h2 { font-weight: 800; color: var(--sb-green-dark); margin: 2px 0 0; font-size: 1.5rem; }
    .or-facts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-top: 18px; }
    .or-fact { padding: 12px 14px; border-radius: 14px; background: var(--sb-green-pale); }
    .or-fact small { display: block; color: var(--sb-muted); font-size: .78rem; }
    .or-fact b { color: var(--sb-text); }
    .or-steps { display: flex; margin: 26px 0 6px; }
    .or-step { flex: 1; text-align: center; position: relative; font-size: .78rem; color: var(--sb-muted); font-weight: 600; }
    .or-step::before { content: ''; position: absolute; top: 19px; left: -50%; width: 100%; height: 3px; background: var(--sb-border); }
    .or-step:first-child::before { display: none; }
    .or-step .dot { position: relative; z-index: 1; width: 40px; height: 40px; margin: 0 auto 8px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
                    background: #fff; border: 2px solid var(--sb-border); font-size: 1.05rem; }
    .or-step.done { color: var(--sb-green-dark); }
    .or-step.done::before { background: var(--primary); }
    .or-step.done .dot { background: var(--primary); border-color: var(--primary); color: #fff; }
    .or-step.now .dot { box-shadow: 0 0 0 6px color-mix(in srgb, var(--primary) 18%, transparent); }
    .or-items { width: 100%; }
    .or-items th { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: var(--sb-muted); font-weight: 700; padding: 0 0 10px; border-bottom: 1px solid var(--sb-border); }
    .or-items td { padding: 12px 0; border-bottom: 1px solid var(--sb-border); vertical-align: top; }
    .or-items .qty { display: inline-flex; min-width: 30px; height: 26px; align-items: center; justify-content: center; border-radius: 8px; font-weight: 800; font-size: .82rem;
                     color: var(--sb-green-dark); background: var(--sb-green-pale); margin-right: 10px; }
    .or-total { display: flex; justify-content: space-between; padding: 6px 0; color: var(--sb-text); }
    .or-total.grand { margin-top: 6px; padding-top: 12px; border-top: 2px dashed var(--sb-border); font-size: 1.15rem; font-weight: 800; color: var(--sb-green-dark); }
    @media (max-width: 575px) { .or-facts { grid-template-columns: 1fr 1fr; } .or-step { font-size: .64rem; } .or-step .dot { width: 32px; height: 32px; font-size: .85rem; } .or-step::before { top: 15px; } }
</style>

<a href="{{ route('frontend.account.orders') }}" class="or-back"><i class="bi bi-arrow-left"></i>Back to My Orders</a>

<div class="ac-card mb-4">
    <div class="ac-card-body">
        <div class="or-top">
            <div><small>Order number</small><h2>{{ $order->order_no }}</h2></div>
            <span class="st {{ $cls }}" style="font-size:.85rem;padding:6px 14px;"><i class="bi {{ $icon }}"></i>{{ $label }}</span>
        </div>

        @if ($order->status === 'cancelled')
            <div class="alert alert-danger mt-3 mb-0 py-2"><i class="bi bi-x-circle me-1"></i>This order was cancelled.</div>
        @else
            <div class="or-steps">
                @foreach (UI::STEPS as $i => $step)
                    @php [$sLabel, , $sIcon] = UI::status($step); @endphp
                    <div class="or-step {{ $i <= $at ? 'done' : '' }} {{ $i === $at ? 'now' : '' }}"><span class="dot"><i class="bi {{ $sIcon }}"></i></span>{{ $sLabel }}</div>
                @endforeach
            </div>
        @endif

        <div class="or-facts">
            <div class="or-fact"><small>Placed on</small><b>{{ \Modules\Restaurant\Support\LocalTime::format($order->created_at) }}</b></div>
            <div class="or-fact"><small>Order type</small><b>{{ $order->order_type_label }}</b></div>
            <div class="or-fact"><small>Table</small><b>{{ $order->table->table_no ?? '—' }}</b></div>
        </div>
        @if ($order->notes)
            <div class="or-fact mt-3"><small>Notes</small><b class="fw-normal">{{ $order->notes }}</b></div>
        @endif
    </div>
</div>

<div class="ac-card">
    <div class="ac-card-head"><h3><i class="bi bi-basket2"></i>Items</h3><span class="text-muted small">{{ $order->items->sum('quantity') }} item(s)</span></div>
    <div class="ac-card-body">
        <table class="or-items">
            <thead><tr><th>Item</th><th class="text-end">Price</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
                @foreach ($order->items as $item)
                <tr>
                    <td><span class="qty">{{ $item->quantity }}×</span><strong style="color: var(--sb-text);">{{ $item->name }}</strong>
                        @if ($item->note)<div class="text-muted small" style="margin-left:40px;">{{ $item->note }}</div>@endif</td>
                    <td class="text-end text-muted">{{ UI::money($item->price, $cur) }}</td>
                    <td class="text-end fw-semibold">{{ UI::money($item->subtotal, $cur) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="ms-auto mt-3" style="max-width: 320px;">
            <div class="or-total"><span class="text-muted">Subtotal</span><span>{{ UI::money($order->subtotal, $cur) }}</span></div>
            @if ($order->discount > 0)<div class="or-total"><span class="text-muted">Discount</span><span style="color: var(--primary);">− {{ UI::money($order->discount, $cur) }}</span></div>@endif
            @if ($order->tax > 0)<div class="or-total"><span class="text-muted">{{ \Modules\Restaurant\Support\Tax::label($order->tax_percent) }}</span><span>{{ UI::money($order->tax, $cur) }}</span></div>@endif
            <div class="or-total grand"><span>Total</span><span>{{ UI::money($order->grand_total, $cur) }}</span></div>
        </div>
    </div>
</div>
@endsection
