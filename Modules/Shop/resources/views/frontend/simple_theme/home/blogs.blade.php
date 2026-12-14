@extends($theme_path . 'common.layout.master_layout')
@section('title', 'Blogs - '.$shop->name)

@section('contant')
@include($view_path . 'component.page_head', ['heading' => 'Blogs'])

<div class="container ip-body">
    @if ($blogs->isNotEmpty())
        <div class="row">
            @foreach ($blogs as $blog)
                <div class="col-lg-4 col-md-6 mb-4">
                    <a class="ip-card" href="{{ route('shop.front.blog', $blog->slug) }}">
                        <span class="ip-img">@if ($blog->image)<img src="{{ $blog->image_path }}" alt="" loading="lazy">@else<i class="far fa-newspaper"></i>@endif</span>
                        <span class="ip-pad">
                            <span class="ip-date">{{ \Modules\Shop\Support\LocalTime::format($blog->published_at, 'd M Y') }}</span>
                            <span class="ip-name">{{ $blog->title }}</span>
                            <span class="ip-text">{{ $blog->summary }}</span>
                            <span class="ip-more">Read more <i class="fas fa-arrow-right"></i></span>
                        </span>
                    </a>
                </div>
            @endforeach
        </div>
        <div class="d-flex justify-content-center">{{ $blogs->links('pagination::bootstrap-4') }}</div>
    @else
        <div class="ip-empty">
            <i class="far fa-newspaper"></i>
            <p>No blog posts yet.</p>
            <a href="{{ route('shop.front.store') }}" class="btn-primary-own">Browse All Products</a>
        </div>
    @endif
</div>
@endsection
