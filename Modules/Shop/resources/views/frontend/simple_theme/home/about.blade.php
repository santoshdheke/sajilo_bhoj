@extends($theme_path . 'common.layout.master_layout')
@section('title', 'About Us - '.$shop->name)

@section('contant')
@include($view_path . 'component.page_head', ['heading' => 'About Us'])

<div class="container ip-body">
    <div class="row align-items-center">
        <div class="col-lg-4 text-center mb-4">
            @if ($shopLogoUrl)
                <img src="{{ $shopLogoUrl }}" alt="{{ $shop->name }}" class="img-fluid" style="max-height:200px;">
            @else
                <span class="ip-img" style="width:180px;height:180px;margin:0 auto;border-radius:8px;font-size:72px;"><i class="fas fa-store"></i></span>
            @endif
        </div>
        <div class="col-lg-8 mb-4">
            <h2 class="ip-sub">{{ $shop->name }}</h2>
            <div class="ip-text">{!! nl2br(e($aboutText)) !!}</div>
            <div class="mt-4">
                <a href="{{ route('shop.front.store') }}" class="btn-primary-own mb-2 mr-2">Shop {{ $productCount ? number_format($productCount).' '.Str::plural('Product', $productCount) : 'Now' }}</a>
                <a href="{{ route('shop.front.contact') }}" class="btn-primary-own mb-2">Contact Us</a>
            </div>
        </div>
    </div>

    @if ($categories->isNotEmpty())
        <h2 class="ip-sub mt-4">What We Sell</h2>
        <div class="row">
            @foreach ($categories as $cat)
                <div class="col-lg-3 col-md-4 col-6 mb-3">
                    <a class="ip-card text-center" href="{{ route('shop.front.category', $cat->slug) }}"><span class="ip-pad font-weight-bold">{{ $cat->title }}</span></a>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
