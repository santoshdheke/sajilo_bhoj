@extends($theme_path . 'common.layout.master_layout')
@section('title', 'Offers - '.$shop->name)

@section('contant')
@include($view_path . 'component.page_head', ['heading' => 'Offers'])

<div class="container ip-body">
    @if ($offers->isNotEmpty())
        <div class="row">
            @foreach ($offers as $offer)
                <div class="col-lg-4 col-sm-6 mb-4">
                    <a class="ip-card" href="{{ $offer->url ?: route('shop.front.store') }}">
                        <span class="ip-img"><img src="{{ $offer->image_path }}" alt="{{ $offer->title ?: 'Offer' }}" loading="lazy"></span>
                        <span class="ip-pad">
                            @if ($offer->title)<span class="ip-name">{{ $offer->title }}</span>@endif
                            @if ($offer->sub_title)<span class="ip-text">{{ $offer->sub_title }}</span>@endif
                            <span class="ip-more">Shop Now <i class="fas fa-arrow-right"></i></span>
                        </span>
                    </a>
                </div>
            @endforeach
        </div>
    @else
        <div class="ip-empty">
            <i class="fas fa-gift"></i>
            <p>No special offers right now. Please check back soon.</p>
            <a href="{{ route('shop.front.store') }}" class="btn-primary-own">Browse All Products</a>
        </div>
    @endif

    @if ($products->isNotEmpty())
        <h2 class="ip-sub mt-4">Latest Products</h2>
        <div class="row" style="margin:0 -8px;">
            @foreach ($products as $product)
                <div class="col-lg-3 col-sm-6 col-6" style="padding:0 8px 20px;">@include($view_path . 'component.single_product')</div>
            @endforeach
        </div>
    @endif
</div>
@endsection
