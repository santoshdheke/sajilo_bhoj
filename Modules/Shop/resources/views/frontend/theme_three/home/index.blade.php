@extends($theme_path . 'common.layout.master_layout')

@section('contant')
@php
    $banners    = Modules\Shop\Models\Banner::active()->get();
    $offer      = Modules\Shop\Models\SpecialOffer::active()->first();
    $sections   = Modules\Shop\Models\Section::with('sectionItems')->get();
    $categories = Modules\Shop\Models\Category::where('parent_id', 0)->with('children')->orderBy('title')->get();
    $storeUrl   = route('shop.front.store');

    // Best deals: discounted products (old price set in admin), the biggest discount first; else the newest products.
    $deals    = Modules\Shop\Models\Product::with('productImage', 'category')->whereColumn('old_price', '>', 'price')->where('price', '>', 0)
        ->orderByRaw('(old_price - price) / old_price DESC')->take(10)->get();
    $latest   = Modules\Shop\Models\Product::with('productImage', 'category')->latest()->take(10)->get();
    $maxOff   = $deals->first()?->discount_percent;

    $slides = $banners->map(fn ($b) => ['title' => $b->title ?: 'Everything You Need in One Place', 'text' => $b->sub_title ?: "Shop smarter, live better with {$shop->name}.", 'image' => $b->image_path, 'url' => $b->url ?: $storeUrl]);
    if ($slides->isEmpty()) {
        $slides = collect([['title' => 'Everything You Need in One Place', 'text' => "Shop smarter, live better with {$shop->name}.", 'image' => null, 'url' => $storeUrl]]);
    }

    // Category tiles show the newest product photo of the category, or its icon.
    $tiles = $categories->take(7)->map(fn ($cat) => [
        'category' => $cat,
        'image'    => Modules\Shop\Models\Product::with('productImage')->has('productImage')
            ->whereIn('category_id', $cat->children->pluck('id')->push($cat->id))->latest()->first()?->image_path,
    ]);

    $rows = collect([
        ['title' => 'Best Deals for You', 'url' => $storeUrl, 'products' => $deals],
        ['title' => 'New Arrivals', 'url' => route('shop.front.store', ['sort' => 'newest']), 'products' => $latest],
    ])->concat($sections->map(fn ($s) => ['title' => $s->title, 'url' => route('shop.front.section', $s), 'products' => $s->products()]))
      ->filter(fn ($row) => $row['products']->isNotEmpty())->values();
@endphp

{{-- ════ HERO ════ --}}
<section class="t3-hero">
    <svg class="t3-blob" viewBox="0 0 560 350" preserveAspectRatio="none" aria-hidden="true">
        <path d="M70 130C130 60 200 120 260 60S400-30 560 10v340H60C-10 290 0 190 70 130z" fill="var(--primary)" opacity=".13"/>
        <path d="M430 350c20-90 60-60 80-130 12-42 30-60 50-66v196z" fill="var(--primary)" opacity=".16"/>
    </svg>
    <div id="t3Hero" class="carousel slide" @if ($slides->count() > 1) data-bs-ride="carousel" data-bs-interval="5500" @endif>
        <div class="carousel-inner">
            @foreach ($slides as $slide)
                @php
                    // The last two words are in the theme colour, like "in One Place".
                    $words = preg_split('/\s+/', trim($slide['title']));
                    $tail  = count($words) > 2 ? implode(' ', array_splice($words, -2)) : (count($words) > 1 ? array_pop($words) : null);
                @endphp
                <div @class(['carousel-item', 'active' => $loop->first])>
                    <div class="container t3-slide">
                        <div class="t3-hero-text">
                            <{{ $loop->first ? 'h1' : 'h2' }} class="t3-hero-title">{{ implode(' ', $words) }} @if ($tail)<em>{{ $tail }}</em>@endif</{{ $loop->first ? 'h1' : 'h2' }}>
                            <p>{{ $slide['text'] }}</p>
                            <a href="{{ $slide['url'] }}" class="t3-btn">Shop Now <i class="bi bi-arrow-right"></i></a>
                            <ul>
                                <li><i class="bi bi-check-lg"></i><span><strong>Fast Delivery</strong>To your door</span></li>
                                <li><i class="bi bi-check-lg"></i><span><strong>Easy Returns</strong>See our policy</span></li>
                                <li><i class="bi bi-check-lg"></i><span><strong>Secure Payments</strong>Your data is safe</span></li>
                            </ul>
                        </div>
                        <div class="t3-hero-art">
                            @if ($slide['image'])<img src="{{ $slide['image'] }}" alt="">@else @include('shop::frontend.theme_three.home.component.cart_art') @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @if ($slides->count() > 1)
            <div class="t3-dots">
                @foreach ($slides as $slide)<button type="button" data-bs-target="#t3Hero" data-bs-slide-to="{{ $loop->index }}" @class(['active' => $loop->first]) aria-label="Slide {{ $loop->iteration }}"></button>@endforeach
            </div>
        @endif
    </div>
</section>

<div class="container">
    {{-- ════ CATEGORY TILES ════ --}}
    @if ($tiles->isNotEmpty())
        <nav class="t3-tiles" aria-label="Categories">
            @foreach ($tiles as $tile)
                <a href="{{ route('shop.front.category', $tile['category']->slug) }}">
                    <span>@if ($tile['image'])<img src="{{ $tile['image'] }}" alt="" loading="lazy">@else<i class="bi {{ $tile['category']->icon }}"></i>@endif</span>
                    {{ $tile['category']->title }}
                </a>
            @endforeach
            <a href="{{ $storeUrl }}"><span><i class="bi bi-grid-3x3-gap-fill"></i></span>{{ $categories->count() > 7 ? 'More Categories' : 'All Products' }}</a>
        </nav>
    @endif

    {{-- ════ PRODUCT ROWS: deals, new arrivals, home sections; the sale banner follows the first row ════ --}}
    @foreach ($rows as $row)
        <section class="t3-row">
            <div class="t3-row-head">
                <h2>{{ $row['title'] }}</h2>
                <a href="{{ $row['url'] }}">View All Products <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="t3-grid">
                @foreach ($row['products']->take(10) as $product)
                    @include($view_path . 'component.product_card', ['product' => $product])
                @endforeach
            </div>
        </section>

        @if ($loop->first)
            <section class="t3-sale">
                <div class="t3-sale-text">
                    <h2>{{ $offer?->title ?: 'Big Savings, Bigger Smiles!' }}</h2>
                    <p>{{ $offer ? $offer->sub_title : ($maxOff ? "Get up to {$maxOff}% OFF on selected items." : 'Great prices on the things you need every day.') }}</p>
                    <a href="{{ $offer?->url ?: route('shop.front.offers') }}">Shop the Sale <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="t3-tag" aria-hidden="true">@if ($maxOff && ! $offer)<small>UP TO</small><b>{{ $maxOff }}%</b><small>OFF</small>@else<small>SPECIAL</small><b class="t3-tag-word">SALE</b>@endif</div>
                <div class="t3-sale-art">
                    @if ($offer?->image_path)<img src="{{ $offer->image_path }}" alt="{{ $offer->title }}" loading="lazy">@else @include('shop::frontend.theme_three.home.component.sale_art') @endif
                </div>
            </section>
        @endif
    @endforeach

    @if ($rows->isEmpty())
        <div class="text-center text-muted py-5"><i class="bi bi-box-seam fs-1 d-block mb-2"></i>Products are coming soon.</div>
    @endif
</div>
@endsection
