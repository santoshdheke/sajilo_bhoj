@extends($theme_path . 'common.layout.master_layout')
@section('title', 'Blogs - '.$shop->name)

@section('contant')
@include($view_path . 'component.page_head', ['heading' => 'Blogs'])

<div class="container py-4">
    @if ($blogs->isNotEmpty())
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            @foreach ($blogs as $blog)
                <div class="col">
                    <a href="{{ route('shop.front.blog', $blog->slug) }}" class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden text-decoration-none sf-lift">
                        <span class="ratio ratio-16x9 bg-brand-soft">
                            @if ($blog->image)
                                <img src="{{ $blog->image_path }}" alt="" class="object-fit-cover" loading="lazy">
                            @else
                                <span class="d-flex align-items-center justify-content-center text-brand fs-1"><i class="bi bi-journal-richtext"></i></span>
                            @endif
                        </span>
                        <span class="card-body d-flex flex-column">
                            <span class="small text-muted mb-1"><i class="bi bi-calendar3 me-1"></i>{{ \Modules\Shop\Support\LocalTime::format($blog->published_at, 'd M Y') }}</span>
                            <span class="h5 fw-bold text-dark text-break">{{ $blog->title }}</span>
                            <span class="text-secondary small text-break mb-3">{{ $blog->summary }}</span>
                            <span class="mt-auto small fw-semibold text-brand">Read more <i class="bi bi-arrow-right"></i></span>
                        </span>
                    </a>
                </div>
            @endforeach
        </div>
        <div class="d-flex justify-content-center mt-4">{{ $blogs->links('pagination::bootstrap-5') }}</div>
    @else
        <div class="card border-0 shadow-sm rounded-4">
            <div class="eh-empty-state py-5">
                <i class="bi bi-journal-richtext"></i>
                <p>No blog posts yet.</p>
                <a href="{{ route('shop.front.store') }}">Browse All Products</a>
            </div>
        </div>
    @endif
</div>
@endsection
