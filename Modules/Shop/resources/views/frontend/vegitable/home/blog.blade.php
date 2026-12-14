@extends($theme_path . 'common.layout.master_layout')
@section('title', $blog->title.' - '.$shop->name)

@section('contant')
@include($view_path . 'component.page_head', ['heading' => $blog->title, 'parent' => ['Blogs', route('shop.front.blogs')]])

<div class="container py-4">
    <div class="row g-4">
        <div class="{{ $other->isNotEmpty() ? 'col-lg-8' : 'col-lg-9 mx-auto' }}">
            <article class="card border-0 shadow-sm rounded-4 overflow-hidden">
                @if ($blog->image)<img src="{{ $blog->image_path }}" alt="" class="w-100 object-fit-cover" style="max-height:420px;">@endif
                <div class="card-body p-4 p-lg-5">
                    <div class="small text-muted mb-3"><i class="bi bi-calendar3 me-1"></i>{{ \Modules\Shop\Support\LocalTime::format($blog->published_at, 'd M Y') }}</div>
                    <div class="text-secondary lh-lg text-break">{!! nl2br(e($blog->body)) !!}</div>
                </div>
            </article>
        </div>
        @if ($other->isNotEmpty())
            <aside class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3 border-start border-4 border-brand ps-2">More Posts</h2>
                        @foreach ($other as $post)
                            <a href="{{ route('shop.front.blog', $post->slug) }}" class="d-block text-decoration-none py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                                <span class="d-block fw-semibold text-dark text-break">{{ $post->title }}</span>
                                <span class="small text-muted">{{ \Modules\Shop\Support\LocalTime::format($post->published_at, 'd M Y') }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        @endif
    </div>
</div>
@endsection
