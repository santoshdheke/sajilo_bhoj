{{--
    Customer account area: profile header + sidebar, shared by every account page.
    Pages: @extends('restaurant::frontend.theme_one.account.layout') and fill @section('account').
--}}
@extends('restaurant::frontend.theme_one.component.layout')

@php
    $acct      = $customer ?? Auth::guard('customer')->user();
    $initials  = \Modules\Restaurant\Support\AccountUi::initials($acct->name);
    $acctNav   = [
        ['frontend.account.index',    'bi-grid-1x2',       'Overview',       'frontend.account.index'],
        ['frontend.account.orders',   'bi-receipt',        'My Orders',      'frontend.account.order*'],
        ['frontend.account.bookings', 'bi-calendar-check', 'Table Bookings', 'frontend.account.bookings'],
        ['frontend.account.profile',  'bi-person-gear',    'Profile',        'frontend.account.profile*'],
        ['frontend.account.password', 'bi-shield-lock',    'Password',       'frontend.account.password*'],
    ];
@endphp

@section('content')
<style>
    /* ── header ── */
    .ac-hero { position: relative; overflow: hidden; padding: 42px 0 96px; color: #fff;
               background: linear-gradient(135deg, color-mix(in srgb, var(--primary) 92%, white) 0%, var(--sb-green-dark) 100%); }
    .ac-hero::before, .ac-hero::after { content: ''; position: absolute; border-radius: 50%; background: rgba(255,255,255,.08); pointer-events: none; }
    .ac-hero::before { width: 340px; height: 340px; right: -90px; top: -150px; }
    .ac-hero::after  { width: 220px; height: 220px; left: -70px; bottom: -110px; }
    .ac-hero .container { position: relative; z-index: 1; display: flex; align-items: center; gap: 20px; flex-wrap: wrap; }
    .ac-avatar { width: 84px; height: 84px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center;
                 font-size: 1.9rem; font-weight: 800; color: var(--sb-green-dark); background: #fff; border: 4px solid rgba(255,255,255,.35);
                 box-shadow: 0 10px 26px rgba(0,0,0,.15); }
    .ac-hello { min-width: 0; flex: 1; }
    .ac-hello small { opacity: .85; font-size: .95rem; }
    .ac-hello h1 { font-size: clamp(1.6rem, 3.4vw, 2.3rem); font-weight: 800; margin: 2px 0 6px; letter-spacing: -.02em; color: #fff; }
    .ac-hello .meta { display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: .9rem; opacity: .92; }
    .ac-points { display: flex; align-items: center; gap: 12px; padding: 12px 18px; border-radius: 16px; background: rgba(255,255,255,.14);
                 border: 1px solid rgba(255,255,255,.25); backdrop-filter: blur(4px); }
    .ac-points i { font-size: 1.7rem; color: #ffe08a; }
    .ac-points b { display: block; font-size: 1.5rem; line-height: 1; }
    .ac-points small { opacity: .85; font-size: .8rem; }

    /* ── body ── */
    .ac-body { margin-top: -62px; padding-bottom: 60px; position: relative; z-index: 2; }
    .ac-card { background: #fff; border-radius: 20px; border: 1px solid var(--sb-border); box-shadow: 0 14px 38px color-mix(in srgb, var(--primary) 9%, transparent); }
    .ac-card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; padding: 18px 22px; border-bottom: 1px solid var(--sb-border); }
    .ac-card-head h2, .ac-card-head h3 { margin: 0; font-weight: 800; font-size: 1.15rem; color: var(--sb-green-dark); display: flex; align-items: center; gap: 10px; }
    .ac-card-head h2 i, .ac-card-head h3 i { color: var(--primary); }
    .ac-card-head a { color: var(--primary); font-weight: 700; font-size: .9rem; text-decoration: none; }
    .ac-card-body { padding: 18px 22px; }

    /* sidebar */
    .ac-side { position: sticky; top: 96px; padding: 10px; }
    .ac-side a, .ac-side button { display: flex; align-items: center; gap: 12px; width: 100%; padding: 12px 14px; border-radius: 12px; border: 0; background: none;
                                  color: var(--sb-text); font-weight: 600; font-size: .95rem; text-decoration: none; transition: .15s; text-align: left; }
    .ac-side a i, .ac-side button i { width: 20px; text-align: center; font-size: 1.05rem; color: var(--primary); }
    .ac-side a:hover, .ac-side button:hover { background: var(--sb-green-pale); color: var(--sb-green-dark); }
    .ac-side a.active { color: #fff; background: linear-gradient(135deg, var(--primary), var(--sb-green-dark)); box-shadow: 0 8px 18px color-mix(in srgb, var(--primary) 25%, transparent); }
    .ac-side a.active i { color: #fff; }
    .ac-side hr { margin: 8px 6px; border-color: var(--sb-border); opacity: 1; }
    .ac-side .ac-logout, .ac-side .ac-logout i { color: #c0392b; }

    /* status pills + order rows */
    .st { display: inline-flex; align-items: center; gap: 5px; padding: 4px 11px; border-radius: 999px; font-size: .76rem; font-weight: 700; white-space: nowrap; }
    .st-pending   { background: #fff4dc; color: #9a6700; }
    .st-confirmed { background: #e0f2fe; color: #0369a1; }
    .st-preparing { background: #ffedd5; color: #c2410c; }
    .st-ready     { background: color-mix(in srgb, var(--primary) 14%, white); color: var(--sb-green-dark); }
    .st-served    { background: #dcfce7; color: #166534; }
    .st-cancelled { background: #fee2e2; color: #b91c1c; }
    .ac-order { display: flex; align-items: center; gap: 14px; padding: 14px 4px; border-bottom: 1px solid var(--sb-border); text-decoration: none; color: inherit; transition: .15s; border-radius: 12px; }
    .ac-order:last-child { border-bottom: 0; }
    .ac-order:hover { background: var(--sb-green-pale); padding-left: 12px; padding-right: 12px; color: inherit; }
    .ac-order .ic { width: 46px; height: 46px; border-radius: 14px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;
                    color: var(--primary); background: var(--sb-green-pale); }
    .ac-order .t { font-weight: 700; color: var(--sb-text); }
    .ac-order .m { color: var(--sb-muted); font-size: .84rem; }
    .ac-order .r { margin-left: auto; text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 4px; }
    .ac-order .amt { font-weight: 800; color: var(--sb-green-dark); white-space: nowrap; }

    .ac-empty { text-align: center; padding: 40px 16px; color: var(--sb-muted); }
    .ac-empty i { display: block; font-size: 2.4rem; color: color-mix(in srgb, var(--primary) 35%, white); margin-bottom: 8px; }
    .ac-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 46px; padding: 0 22px; border: 0; border-radius: 999px; font-weight: 700;
              color: #fff; text-decoration: none; transition: .15s; background: linear-gradient(135deg, color-mix(in srgb, var(--primary) 88%, white), var(--sb-green-dark));
              box-shadow: 0 10px 22px color-mix(in srgb, var(--primary) 26%, transparent); }
    .ac-btn:hover { color: #fff; transform: translateY(-1px); filter: brightness(1.05); }
    .ac-btn.ghost { color: var(--sb-green-dark); background: var(--sb-green-pale); box-shadow: none; }
    .ac-flash { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 14px; margin-bottom: 18px; font-weight: 600;
                background: color-mix(in srgb, var(--primary) 10%, white); color: var(--sb-green-dark); border: 1px solid color-mix(in srgb, var(--primary) 20%, white); }

    /* forms */
    .ac-form .form-label { display: flex; align-items: center; gap: 8px; font-weight: 700; font-size: .9rem; color: var(--sb-text); }
    .ac-form .form-label i { color: var(--primary); }
    .ac-form .form-control { height: 46px; border-radius: 12px; border: 1px solid color-mix(in srgb, var(--primary) 18%, white); padding: 0 16px; }
    .ac-form textarea.form-control { height: auto; padding: 12px 16px; }
    .ac-form .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 15%, transparent); }
    .ac-form .pass-wrap { position: relative; }
    .ac-form .pass-wrap .form-control { padding-right: 46px; }
    .ac-form .toggle-pass { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); border: 0; background: none; color: color-mix(in srgb, var(--primary) 60%, #666); padding: 6px 8px; }

    @media (max-width: 991px) {
        .ac-hero { padding: 30px 0 84px; }
        .ac-side { position: static; display: flex; gap: 6px; overflow-x: auto; padding: 8px; scrollbar-width: none; }
        .ac-side::-webkit-scrollbar { display: none; }
        .ac-side a, .ac-side button { width: auto; white-space: nowrap; padding: 10px 14px; }
        .ac-side hr, .ac-side form { display: none; }
    }
    @media (max-width: 575px) {
        .ac-avatar { width: 64px; height: 64px; font-size: 1.4rem; }
        .ac-points { width: 100%; }
        .ac-card-head, .ac-card-body { padding-left: 16px; padding-right: 16px; }
        .ac-order .ic { display: none; }
    }
</style>

<section class="ac-hero">
    <div class="container">
        <span class="ac-avatar">{{ $initials }}</span>
        <div class="ac-hello">
            <small>Namaste,</small>
            <h1>{{ $acct->name }}</h1>
            <div class="meta">
                <span><i class="bi bi-envelope me-1"></i>{{ $acct->email }}</span>
                @if ($acct->phone)<span><i class="bi bi-telephone me-1"></i>{{ $acct->phone }}</span>@endif
                <span><i class="bi bi-calendar3 me-1"></i>Member since {{ $acct->created_at?->format('M Y') }}</span>
            </div>
        </div>
        <div class="ac-points" title="You earn 1 point for every {{ $currencySymbol ?? 'Rs.' }} 100 you spend on online orders">
            <i class="bi bi-star-fill"></i>
            <div><b>{{ number_format((int) $acct->loyalty_points) }}</b><small>Loyalty points</small></div>
        </div>
    </div>
</section>

<section class="ac-body">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3">
                <nav class="ac-card ac-side" aria-label="My account">
                    @foreach ($acctNav as [$route, $icon, $label, $pattern])
                        <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}"><i class="bi {{ $icon }}"></i>{{ $label }}</a>
                    @endforeach
                    <hr>
                    <form method="POST" action="{{ route('frontend.auth.logout') }}">
                        @csrf
                        <button type="submit" class="ac-logout"><i class="bi bi-box-arrow-right"></i>Logout</button>
                    </form>
                </nav>
            </div>
            <div class="col-lg-9">
                @if (session('account_status'))
                    <div class="ac-flash"><i class="bi bi-check-circle-fill"></i>{{ session('account_status') }}</div>
                @endif
                @yield('account')
            </div>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.getElementById(btn.dataset.togglePass), show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
});
</script>
@endsection
