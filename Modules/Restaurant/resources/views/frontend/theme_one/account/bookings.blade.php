@extends('restaurant::frontend.theme_one.account.layout')

@section('account')
<style>
    .bk-row { display: flex; align-items: center; gap: 16px; padding: 14px 0; border-bottom: 1px solid var(--sb-border); }
    .bk-row:last-child { border-bottom: 0; }
    .bk-date { width: 62px; flex-shrink: 0; text-align: center; border-radius: 14px; overflow: hidden; border: 1px solid var(--sb-border); }
    .bk-date span { display: block; padding: 2px 0; font-size: .7rem; font-weight: 800; text-transform: uppercase; color: #fff; background: var(--primary); }
    .bk-date b { display: block; font-size: 1.4rem; padding: 3px 0; color: var(--sb-green-dark); }
    .bk-row.past .bk-date span { background: color-mix(in srgb, var(--primary) 40%, #9aa59f); }
    .bk-row .t { font-weight: 700; color: var(--sb-text); }
    .bk-row .m { color: var(--sb-muted); font-size: .85rem; display: flex; flex-wrap: wrap; gap: 4px 14px; }
    .bk-row .m i { color: var(--primary); }
    .bk-row .st { margin-left: auto; }
</style>

<div class="ac-card mb-4">
    <div class="ac-card-head">
        <h2><i class="bi bi-calendar-check"></i>Upcoming bookings</h2>
        <a href="{{ route('frontend.table.index') }}" class="ac-btn" style="height:38px;padding:0 16px;font-size:.88rem;"><i class="bi bi-plus-lg"></i>Book a table</a>
    </div>
    <div class="ac-card-body py-2">
        @forelse ($upcoming as $b)
            <div class="bk-row">
                <div class="bk-date"><span>{{ $b->booking_date->format('M') }}</span><b>{{ $b->booking_date->format('d') }}</b></div>
                <div style="min-width:0;">
                    <div class="t">{{ $b->booking_date->toDateString() === \Modules\Restaurant\Support\LocalTime::today() ? 'Today' : ($b->booking_date->toDateString() === \Modules\Restaurant\Support\LocalTime::now()->addDay()->toDateString() ? 'Tomorrow' : $b->booking_date->format('l')) }}, {{ $b->time_formatted }}</div>
                    <div class="m">
                        <span><i class="bi bi-grid-3x3-gap"></i> {{ $b->floorTable?->table_no }}{{ $b->floorTable?->room ? ' · ' . $b->floorTable->room->name : '' }}</span>
                        <span><i class="bi bi-people"></i> {{ $b->party_size }} {{ \Illuminate\Support\Str::plural('guest', $b->party_size) }}</span>
                    </div>
                </div>
                <span class="st {{ $b->status === 'confirmed' ? 'st-served' : 'st-pending' }}"><i class="bi {{ $b->status === 'confirmed' ? 'bi-check-circle-fill' : 'bi-hourglass-split' }}"></i>{{ $b->status === 'confirmed' ? 'Confirmed' : 'Waiting for confirmation' }}</span>
            </div>
        @empty
            <div class="ac-empty"><i class="bi bi-calendar-plus"></i>No upcoming bookings. Reserve a table for your next visit.</div>
        @endforelse
    </div>
</div>

@if ($past->isNotEmpty())
<div class="ac-card">
    <div class="ac-card-head"><h3><i class="bi bi-clock-history"></i>Past &amp; cancelled</h3></div>
    <div class="ac-card-body py-2">
        @foreach ($past as $b)
            <div class="bk-row past">
                <div class="bk-date"><span>{{ $b->booking_date->format('M') }}</span><b>{{ $b->booking_date->format('d') }}</b></div>
                <div style="min-width:0;">
                    <div class="t">{{ $b->booking_date->format('d M Y') }}, {{ $b->time_formatted }}</div>
                    <div class="m"><span><i class="bi bi-grid-3x3-gap"></i> {{ $b->floorTable?->table_no }}</span><span><i class="bi bi-people"></i> {{ $b->party_size }}</span></div>
                </div>
                <span class="st {{ ['cancelled' => 'st-cancelled', 'confirmed' => 'st-served'][$b->status] ?? 'st-pending' }}">{{ ['cancelled' => 'Cancelled', 'confirmed' => 'Completed'][$b->status] ?? 'Past' }}</span>
            </div>
        @endforeach
    </div>
</div>
@endif

<p class="text-muted small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Bookings made with your email or phone number show here.</p>
@endsection
