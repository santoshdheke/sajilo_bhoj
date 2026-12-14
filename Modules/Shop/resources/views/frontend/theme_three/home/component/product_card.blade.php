{{-- Product card of theme three. Params: $product (others of the Market card are ignored). --}}
@php $url = route('shop.front.product', ['category' => $product->category->slug ?? 'product', 'product' => $product->slug]); @endphp
<div class="t3-card">
    <a href="{{ $url }}" class="t3-card-img">
        @if ($product->image_path)
            <img src="{{ $product->image_path }}" alt="{{ $product->name }}" loading="lazy">
        @else
            <i class="bi {{ $product->category->icon ?? 'bi-image' }}"></i>
        @endif
    </a>
    @if ($product->discount_percent)
        <span class="t3-off">-{{ $product->discount_percent }}%</span>
    @elseif ($product->created_at && $product->created_at->diffInDays() < 30)
        <span class="t3-off t3-new">New</span>
    @endif
    <button type="button" class="t3-heart" data-wish="{{ $product->id }}" data-name="{{ $product->name }}" aria-label="Save {{ $product->name }}" title="Save for later"><i class="bi bi-heart"></i></button>
    <div class="t3-card-body">
        <a href="{{ $url }}" class="t3-card-name">{{ $product->name }}</a>
        <div class="t3-price">Rs. {{ number_format((float) $product->price) }}@if ($product->discount_percent) <del>Rs. {{ number_format((float) $product->old_price) }}</del>@endif</div>
        <div class="t3-card-foot">
            <span>{{ $product->category->title ?? '' }}</span>
            <form action="{{ route('shop.front.cart.add') }}" method="POST">
                @csrf
                <input type="hidden" name="product" value="{{ json_encode(['id' => $product->id]) }}">
                <input type="hidden" name="quantity" value="1">
                <input type="hidden" name="button_type" value="add_to_cart">
                <button class="t3-cart-btn" aria-label="Add {{ $product->name }} to cart" title="Add to cart"><i class="bi bi-cart3"></i></button>
            </form>
        </div>
    </div>
</div>
