@extends($theme_path . 'common.layout.master_layout')
@section('title', 'About Us - '.$shop->name)

@section('contant')
@include($view_path . 'component.page_head', ['heading' => 'About Us'])

<div class="container py-4">
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 p-lg-5">
            <div class="row g-4 align-items-center">
                <div class="col-lg-4 text-center">
                    @if ($shopLogoUrl)
                        <img src="{{ $shopLogoUrl }}" alt="{{ $shop->name }}" class="img-fluid" style="max-height:200px;">
                    @else
                        <span class="rounded-4 bg-brand-soft text-brand d-inline-flex align-items-center justify-content-center" style="width:180px;height:180px;font-size:5rem;"><i class="bi bi-shop"></i></span>
                    @endif
                </div>
                <div class="col-lg-8">
                    <h2 class="h3 fw-bold mb-3">{{ $shop->name }}</h2>
                    <div class="text-secondary lh-lg text-break">{!! nl2br(e($aboutText)) !!}</div>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a href="{{ route('shop.front.store') }}" class="btn btn-brand px-4"><i class="bi bi-bag-fill me-1"></i> Shop {{ $productCount ? number_format($productCount).' '.Str::plural('Product', $productCount) : 'Now' }}</a>
                        <a href="{{ route('shop.front.contact') }}" class="btn btn-outline-brand px-4"><i class="bi bi-telephone-fill me-1"></i> Contact Us</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($categories->isNotEmpty())
        <section class="mt-5">
            <h2 class="h5 fw-bold mb-3 border-start border-4 border-brand ps-2">What We Sell</h2>
            <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-6 g-3">
                @foreach ($categories as $cat)
                    <div class="col">
                        <a href="{{ route('shop.front.category', $cat->slug) }}" class="card h-100 border-0 shadow-sm rounded-3 text-center text-decoration-none p-3 sf-lift">
                            <span class="text-brand fs-2"><i class="bi {{ $cat->icon }}"></i></span>
                            <span class="small fw-semibold text-dark">{{ $cat->title }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
