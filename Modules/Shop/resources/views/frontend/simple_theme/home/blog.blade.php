@extends($theme_path . 'common.layout.master_layout')
@section('title', $blog->title.' - '.$shop->name)

@section('contant')
@include($view_path . 'component.page_head', ['heading' => $blog->title, 'parent' => ['Blogs', route('shop.front.blogs')]])

<div class="container ip-body">
    <div class="row">
        <article class="{{ $other->isNotEmpty() ? 'col-lg-8' : 'col-lg-9 mx-auto' }} mb-4">
            @if ($blog->image)<img src="{{ $blog->image_path }}" alt="" style="width:100%;max-height:420px;object-fit:cover;border-radius:8px;margin-bottom:24px;">@endif
            <span class="ip-date">{{ \Modules\Shop\Support\LocalTime::format($blog->published_at, 'd M Y') }}</span>
            <div class="ip-text">{!! nl2br(e($blog->body)) !!}</div>
        </article>
        @if ($other->isNotEmpty())
            <aside class="col-lg-4">
                <div class="ip-card" style="height:auto;">
                    <div class="ip-pad">
                        <h2 class="ip-sub">More Posts</h2>
                        @foreach ($other as $post)
                            <a href="{{ route('shop.front.blog', $post->slug) }}" style="display:block;padding:10px 0;color:#222;{{ $loop->last ? '' : 'border-bottom:1px solid #ebebeb;' }}">
                                <strong>{{ $post->title }}</strong>
                                <span class="ip-date mb-0">{{ \Modules\Shop\Support\LocalTime::format($post->published_at, 'd M Y') }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        @endif
    </div>
</div>
@endsection
