@extends('shop::admin.theme_one.component.layout')
@section('title', 'Blogs')

@section('content')
<div class="page-head mb-4">
    <div class="page-title mb-0"><h2>Blogs</h2><p>Posts shown on your store's <a href="{{ route('shop.front.blogs') }}" target="_blank">Blogs page</a>.</p></div>
    <a class="btn btn-primary" href="{{ route('shop.admin.blog.create') }}"><i class="bi bi-plus-lg me-1"></i>Add post</a>
</div>

<div class="card-soft table-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th style="width:120px;">Image</th><th>Title</th><th>Published</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($blogs as $blog)
                        <tr>
                            <td>@if ($blog->image)<img src="{{ $blog->image_path }}" alt="" style="width:96px;height:54px;object-fit:cover;border-radius:10px;">@else<span class="thumb"><i class="bi bi-image"></i></span>@endif</td>
                            <td><span class="fw-semibold">{{ $blog->title }}</span><div class="text-muted small">/blogs/{{ $blog->slug }}</div></td>
                            <td>{{ \Modules\Shop\Support\LocalTime::format($blog->published_at, 'd M Y') ?: '—' }}</td>
                            <td><span class="pill {{ $blog->status ? 'pill-green' : 'pill-gray' }}">{{ $blog->status ? 'Shown' : 'Hidden' }}</span></td>
                            <td><div class="d-flex gap-1">
                                @if ($blog->status)<a class="tbl-action view" href="{{ route('shop.front.blog', $blog->slug) }}" target="_blank" title="View"><i class="bi bi-eye"></i></a>@endif
                                <a class="tbl-action edit" href="{{ route('shop.admin.blog.edit', $blog) }}" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('shop.admin.blog.destroy', $blog) }}" data-confirm="Delete this post?">@csrf @method('DELETE')<button class="tbl-action del" title="Delete"><i class="bi bi-trash"></i></button></form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-row"><i class="bi bi-journal-richtext"></i>No blog posts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($blogs->hasPages())<div class="p-3">{{ $blogs->links('pagination::bootstrap-5') }}</div>@endif
    </div>
</div>
@endsection
