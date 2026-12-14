{{-- Theme three: own header, footer and stylesheet; page shell, mobile menu and scripts come from the Market layout. --}}
@extends('shop::frontend.vegitable.common.layout.master_layout')

@php
    $t3Pale       = $brand['text'] !== 'ffffff';
    $t3CartCount  = \Modules\Shop\Support\Cart::lines()->sum('quantity');
    $t3Categories = Modules\Shop\Models\Category::where('parent_id', 0)->orderBy('title')->get();
    $t3Customer   = auth('shop_customer')->user();
    $t3TrackUrl   = $t3Customer ? route('shop.front.account.orders') : route('shop.front.login');
    $t3Menu       = ['shop.front.home' => 'Home', 'shop.front.store' => 'Shop', 'shop.front.offers' => 'Offers', 'shop.front.blogs' => 'Blogs', 'shop.front.about' => 'About', 'shop.front.contact' => 'Contact'];
    $t3Bag        = '<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M16 16v-3a8 8 0 0116 0v3" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"/><path d="M8 14h32l3 28a3 3 0 01-3 3H8a3 3 0 01-3-3z" fill="currentColor"/><path d="M16 26c2 7 14 7 16 0" fill="none" stroke="var(--t3-bag-face, #fff)" stroke-width="3.4" stroke-linecap="round"/></svg>';
@endphp

@push('css')
    <link href="{{ asset('shop/frontend/theme_three/css/style.css') }}?v={{ filemtime(public_path('shop/frontend/theme_three/css/style.css')) }}" rel="stylesheet">
    {{-- Pale theme colours (dark text on them): dark shade for text on white and for the sale button. --}}
    <style>:root { {{ $t3Pale ? '--t3-ink: var(--dark); --t3-sun: var(--dark); --t3-sun-text: #fff;' : '--t3-ink: var(--primary); --t3-sun: #fbbf24; --t3-sun-text: #1f2937;' }} }</style>
@endpush

@section('site_header')
<div class="t3-top">
    <div class="container d-flex align-items-center justify-content-between gap-3">
        <span class="text-truncate">{{ $settings->announcement ?: 'Welcome to '.$shop->name.'!' }}</span>
        <nav class="t3-top-links" aria-label="Help">
            <a href="{{ $t3TrackUrl }}">Track Order</a>
            <a href="{{ route('shop.front.page.refund') }}" class="d-none d-sm-inline">Returns</a>
            <a href="{{ route('shop.front.contact') }}">Contact</a>
            @if ($shop->phone)<a href="tel:{{ $shop->phone }}" class="d-none d-md-inline"><i class="bi bi-telephone me-1"></i>{{ $shop->phone }}</a>@endif
        </nav>
    </div>
</div>

<header class="t3-header">
    <div class="container t3-head">
        <button class="t3-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-label="Menu"><i class="bi bi-list"></i></button>
        <a href="{{ route('shop.front.home') }}" class="t3-logo">
            @if ($shopLogoUrl)<img src="{{ $shopLogoUrl }}" alt="">@else{!! $t3Bag !!}@endif
            <span>{{ $shop->name }}</span>
        </a>
        <form class="t3-search" action="{{ route('shop.front.store') }}" method="GET" role="search">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search for products..." aria-label="Search for products">
            <button type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
        </form>
        <div class="t3-actions">
            <div class="dropdown d-none d-lg-block">
                <button class="t3-account" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-person"></i><span>{{ $t3Customer ? Str::limit($t3Customer->first_name, 12) : 'Account' }}</span><i class="bi bi-chevron-down"></i></button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                    @if ($t3Customer)
                        <li><a class="dropdown-item" href="{{ route('shop.front.account.dashboard') }}">Dashboard</a></li>
                        <li><a class="dropdown-item" href="{{ route('shop.front.account.orders') }}">My Orders</a></li>
                        <li><a class="dropdown-item" href="{{ route('shop.front.account.profile') }}">My Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><button class="dropdown-item" type="submit" form="veg-logout-form">Logout</button></li>
                    @else
                        <li><a class="dropdown-item" href="{{ route('shop.front.login') }}">Sign In</a></li>
                        <li><a class="dropdown-item" href="{{ route('shop.front.register') }}">Create Account</a></li>
                    @endif
                </ul>
            </div>
            <a href="{{ route('shop.front.store') }}" class="t3-icon" id="t3Saved" data-store="{{ route('shop.front.store') }}" aria-label="Saved products" title="Saved products"><i class="bi bi-heart"></i></a>
            <a href="{{ route('shop.front.checkout') }}" class="t3-icon" aria-label="Cart, {{ $t3CartCount }} items" title="Cart"><i class="bi bi-cart3"></i>@if ($t3CartCount)<b>{{ $t3CartCount > 99 ? '99+' : $t3CartCount }}</b>@endif</a>
        </div>
    </div>

    <div class="container d-none d-lg-block">
        <nav class="t3-nav" aria-label="Main">
            <div class="dropdown">
                <button class="t3-allcat" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-list"></i>All Categories<i class="bi bi-chevron-down"></i></button>
                <ul class="dropdown-menu shadow border-0">
                    @foreach ($t3Categories as $cat)
                        <li><a class="dropdown-item" href="{{ route('shop.front.category', $cat->slug) }}"><i class="bi {{ $cat->icon }}"></i>{{ $cat->title }}</a></li>
                    @endforeach
                    <li><a class="dropdown-item" href="{{ route('shop.front.store') }}"><i class="bi bi-grid"></i>All Products</a></li>
                </ul>
            </div>
            @foreach ($t3Menu as $name => $label)
                <a href="{{ route($name) }}" @class(['active' => request()->routeIs($name, $name === 'shop.front.blogs' ? 'shop.front.blog' : $name)])>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</header>
@endsection

@section('site_footer')
<section class="t3-trust">
    <div class="container">
        @foreach ([['bi-truck', 'Fast Delivery', 'Right to your door'], ['bi-headset', 'Customer Support', "We're here to help"], ['bi-shield-fill-check', 'Secure Payment', 'Your data is safe'], ['bi-box-seam', 'Easy Returns', 'See our return policy']] as [$icon, $title, $text])
            <div><i class="bi {{ $icon }}"></i><span><strong>{{ $title }}</strong>{{ $text }}</span></div>
        @endforeach
    </div>
</section>

<footer class="t3-footer">
    <div class="container t3-foot">
        <div class="t3-foot-about">
            <a href="{{ route('shop.front.home') }}" class="t3-logo">
                @if ($shopLogoUrl)<img src="{{ $shopLogoUrl }}" alt="">@else{!! $t3Bag !!}@endif
                <span>{{ $shop->name }}</span>
            </a>
            <p>{{ Str::limit((string) $settings->about_us, 180) ?: 'Your trusted online store'.($shop->address ? ' in '.$shop->address : '').'. Shop with confidence and enjoy the best deals.' }}</p>
            @if ($socialLinks)
                <div class="t3-social">
                    @foreach ($socialLinks as $link)
                        <a href="{{ $link['url'] }}" target="_blank" rel="noopener" aria-label="{{ $link['label'] }}" title="{{ $link['label'] }}"><i class="bi {{ $link['bi'] }}"></i></a>
                    @endforeach
                </div>
            @endif
        </div>
        <div>
            <h2>Quick Links</h2>
            @foreach ($t3Menu as $name => $label)<a href="{{ route($name) }}">{{ $label }}</a>@endforeach
        </div>
        <div>
            <h2>Customer Care</h2>
            <a href="{{ $t3TrackUrl }}">Track Order</a>
            <a href="{{ route('shop.front.page.refund') }}">Returns &amp; Refunds</a>
            <a href="{{ route('shop.front.contact') }}">Help Center</a>
            @if ($shop->phone)<a href="tel:{{ $shop->phone }}">{{ $shop->phone }}</a>@endif
            @if ($shop->email)<a href="mailto:{{ $shop->email }}">{{ $shop->email }}</a>@endif
        </div>
        <div class="t3-news">
            <h2>Subscribe to our Newsletter</h2>
            <p>Get the latest deals and updates.</p>
            {{-- Arrives in Admin → Messages, like the contact form. --}}
            <form action="{{ route('shop.front.contact.send') }}" method="POST">
                @csrf
                <input type="hidden" name="name" value="Newsletter subscriber">
                <input type="hidden" name="subject" value="Newsletter">
                <input type="hidden" name="message" value="Please send me the latest deals and updates.">
                <input type="email" name="email" required maxlength="100" placeholder="Enter your email address" aria-label="Email address" autocomplete="email">
                <button type="submit">Subscribe</button>
            </form>
        </div>
    </div>
    <div class="t3-copy">
        <div class="container">
            <span>&copy; {{ date('Y') }} {{ $shop->name }}. All rights reserved.</span>
            <nav aria-label="Policies"><a href="{{ route('shop.front.page.privacy') }}">Privacy Policy</a><a href="{{ route('shop.front.page.terms') }}">Terms &amp; Conditions</a><a href="{{ route('shop.front.page.refund') }}">Refund Policy</a></nav>
        </div>
    </div>
</footer>
@endsection

@push('js')
<script>
// Header heart: opens the products saved in this browser (same list as the hearts on product cards).
document.getElementById('t3Saved').addEventListener('click', function (e) {
    var saved = [];
    try { saved = JSON.parse(localStorage.getItem('sf-saved-{{ $shop->id }}') || '[]'); } catch (err) {}
    e.preventDefault();
    if (!saved.length) { notify.error('No saved products yet. Tap the heart on a product to save it.'); return; }
    location.href = this.dataset.store + '?saved=' + saved.join(',');
});
</script>
@endpush
