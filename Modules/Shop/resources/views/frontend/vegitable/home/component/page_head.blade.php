{{-- Title bar with breadcrumb of the information pages. Params: $heading, optional $parent ([label, url]). --}}
<div class="eh-breadcrumb-bar">
    <div class="container">
        <h1 class="mb-1">{{ $heading }}</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('shop.front.home') }}">Home</a></li>
            @isset($parent)<li class="breadcrumb-item"><a href="{{ $parent[1] }}">{{ $parent[0] }}</a></li>@endisset
            <li class="breadcrumb-item active" aria-current="page">{{ Str::limit($heading, 60) }}</li>
        </ol></nav>
    </div>
</div>
