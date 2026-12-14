@extends('shop::admin.theme_one.component.layout')
@section('title', $blog->exists ? 'Edit post' : 'Add post')

@section('content')
<div class="page-head mb-4">
    <div class="page-title mb-0"><h2>{{ $blog->exists ? 'Edit post' : 'Add post' }}</h2><p>Shown on your store's Blogs page.</p></div>
    <a class="btn btn-secondary" href="{{ route('shop.admin.blog.index') }}"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form method="POST" action="{{ $blog->exists ? route('shop.admin.blog.update', $blog) : route('shop.admin.blog.store') }}" enctype="multipart/form-data" class="row g-4">
    @csrf
    @if ($blog->exists) @method('PUT') @endif
    <div class="col-lg-8">
        <div class="card-soft"><div class="card-body row g-3">
            <div class="col-12"><label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                <input class="form-control @error('title') is-invalid @enderror" name="title" value="{{ old('title', $blog->title) }}" maxlength="255" required data-slug-source="#blogSlug"></div>
            <div class="col-12"><label class="form-label fw-semibold">URL <span class="text-danger">*</span></label>
                <div class="input-group"><span class="input-group-text">/blogs/</span><input class="form-control @error('slug') is-invalid @enderror" id="blogSlug" name="slug" value="{{ old('slug', $blog->slug) }}" maxlength="255" pattern="[a-z0-9\-]+" title="Small letters, numbers and dashes" required></div></div>
            <div class="col-12"><label class="form-label fw-semibold">Short text</label>
                <textarea class="form-control" name="excerpt" rows="2" maxlength="500" placeholder="Shown in the list. Leave empty to use the start of the post.">{{ old('excerpt', $blog->excerpt) }}</textarea></div>
            <div class="col-12"><label class="form-label fw-semibold">Text <span class="text-danger">*</span></label>
                <textarea class="form-control @error('body') is-invalid @enderror" name="body" rows="14" maxlength="20000" required>{{ old('body', $blog->body) }}</textarea></div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card-soft"><div class="card-body">
            <label class="form-label fw-semibold">Image</label>
            @if ($blog->image)
                <img src="{{ $blog->image_path }}" alt="" class="w-100 mb-2" style="border-radius:12px;max-height:200px;object-fit:cover;">
                <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="removeImage"><label class="form-check-label small" for="removeImage">Remove image</label></div>
            @endif
            <input class="form-control @error('image') is-invalid @enderror" type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <div class="form-text mb-3">A wide image works best. Up to 4 MB.</div>
            <div class="form-check form-switch mb-4"><input type="hidden" name="status" value="0"><input class="form-check-input" type="checkbox" name="status" value="1" id="status" @checked(old('status', $blog->status))><label class="form-check-label" for="status">Show on the storefront</label></div>
            <button class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Save post</button>
        </div></div>
    </div>
</form>
@endsection
