{{-- Title and shared styles of the information pages. Params: $heading, optional $parent ([label, url]). --}}
@push('css')
<style>
    .ip-hero { background: #faf9f7; border-bottom: 1px solid #ebebeb; padding: 28px 0 22px; }
    .ip-crumb { font-size: 12px; color: #888; margin-bottom: 6px; }
    .ip-crumb a { color: var(--primary); }
    .ip-title { font-family: 'Playfair Display', Georgia, serif; font-size: 28px; font-weight: 700; font-style: italic; color: #1a1a1a; margin: 0; overflow-wrap: anywhere; }
    .ip-body { padding-top: 40px; padding-bottom: 64px; }
    .ip-card { display: block; height: 100%; background: #fff; border: 1px solid #ebebeb; border-radius: 8px; overflow: hidden; color: #222; transition: box-shadow .2s; }
    a.ip-card:hover { color: #222; box-shadow: 0 10px 28px rgba(0, 0, 0, .09); }
    .ip-img { display: flex; align-items: center; justify-content: center; height: 220px; background: var(--primary15); color: var(--primary); font-size: 44px; }
    .ip-img img { width: 100%; height: 100%; object-fit: cover; }
    .ip-pad { display: block; padding: 20px; overflow-wrap: anywhere; }
    .ip-date { display: block; font-size: 12px; color: #888; margin-bottom: 6px; }
    .ip-name { display: block; font-size: 17px; font-weight: 700; margin-bottom: 8px; }
    .ip-text { color: #555; line-height: 1.9; font-size: 15px; overflow-wrap: anywhere; }
    .ip-more { display: block; margin-top: 12px; font-weight: 600; color: var(--primary); }
    .ip-sub { font-size: 20px; font-weight: 700; margin-bottom: 20px; }
    .ip-empty { text-align: center; padding: 56px 0; color: #777; }
    .ip-empty i { font-size: 44px; color: #ccc; display: block; margin-bottom: 14px; }
    .ip-empty .btn-primary-own { margin-top: 20px; }
    .ip-body .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px var(--primary15); }
    .ip-body .page-link { color: var(--primary); }
    .ip-body .page-item.active .page-link { background: var(--primary); border-color: var(--primary); color: var(--clr-text); }
</style>
@endpush
<div class="ip-hero">
    <div class="container">
        <div class="ip-crumb"><a href="{{ route('shop.front.home') }}">Home</a> &rsaquo; @isset($parent)<a href="{{ $parent[1] }}">{{ $parent[0] }}</a> &rsaquo; @endisset{{ Str::limit($heading, 60) }}</div>
        <h1 class="ip-title">{{ $heading }}</h1>
    </div>
</div>
