@extends($theme_path . 'common.layout.master_layout')
@section('title', 'Offers - '.$shop->name)

@section('contant')
@include($view_path . 'component.page_head', ['heading' => 'Offers'])

<div class="container py-4">
    @if ($offers->isNotEmpty())
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
            @foreach ($offers as $offer)
                <div class="col">
                    <a href="{{ $offer->url ?: route('shop.front.store') }}" class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden text-decoration-none sf-lift">
                        <span class="ratio ratio-4x3 bg-white"><img src="{{ $offer->image_path }}" alt="{{ $offer->title ?: 'Offer' }}" class="object-fit-contain p-3" loading="lazy"></span>
                        <span class="card-body d-flex flex-column">
                            @if ($offer->title)<span class="h5 fw-bold text-dark mb-1">{{ $offer->title }}</span>@endif
                            @if ($offer->sub_title)<span class="text-secondary mb-3">{{ $offer->sub_title }}</span>@endif
                            <span class="mt-auto fw-semibold text-brand">Shop Now <i class="bi bi-arrow-right"></i></span>
                        </span>
                    </a>
                </div>
            @endforeach
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-4">
            <div class="eh-empty-state py-5">
                <i class="bi bi-gift"></i>
                <p>No special offers right now. Please check back soon.</p>
                <a href="{{ route('shop.front.store') }}">Browse All Products</a>
            </div>
        </div>
    @endif

    @if ($products->isNotEmpty())
        <section class="mt-5">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="h5 fw-bold mb-0 border-start border-4 border-brand ps-2">Latest Products</h2>
                <a href="{{ route('shop.front.store') }}" class="small fw-semibold text-brand text-decoration-none">All Products <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-6 g-3">
                @foreach ($products as $product)
                    <div class="col">@include($view_path . 'component.product_card', ['product' => $product])</div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
