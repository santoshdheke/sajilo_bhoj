@extends('restaurant::admin.theme_one.component.layout')

@section('content')
<style>
.msg-card        { padding:18px 20px; margin-bottom:14px; }
.msg-card.unread { border-left:4px solid var(--primary); }
.msg-card h6     { margin:0; font-weight:700; }
.msg-card .meta  { font-size:.82rem; color:var(--muted); }
.msg-card .body  { white-space:pre-line; overflow-wrap:anywhere; margin:12px 0 14px; font-size:.93rem; }
</style>

<div class="page-title mb-4">
    <h2>Messages</h2>
    <p>Sent by guests from the Contact page of your website. <strong id="unreadCount">{{ $unread }}</strong> unread.</p>
</div>

<div id="msgList">
    @forelse ($messages as $m)
    <div class="card-soft msg-card {{ $m->read_at ? '' : 'unread' }}" data-id="{{ $m->id }}">
        <div class="d-flex justify-content-between gap-3 flex-wrap">
            <div>
                <h6>{{ $m->subject }}</h6>
                <div class="meta">{{ $m->name }} · {{ $m->email }}</div>
            </div>
            <div class="meta">{{ \Modules\Restaurant\Support\LocalTime::format($m->created_at) }}</div>
        </div>
        <div class="body">{{ $m->message }}</div>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-primary btn-sm" href="mailto:{{ $m->email }}?subject={{ rawurlencode('Re: ' . $m->subject) }}"><i class="bi bi-reply me-1"></i>Reply</a>
            @unless ($m->read_at)<button type="button" class="btn btn-soft btn-sm" data-act="read"><i class="bi bi-check2 me-1"></i>Mark as read</button>@endunless
            <button type="button" class="btn btn-outline-danger btn-sm" data-act="delete"><i class="bi bi-trash me-1"></i>Delete</button>
        </div>
    </div>
    @empty
    <div class="card-soft text-center text-muted py-5">
        <i class="bi bi-envelope-open" style="font-size:2rem;display:block;margin-bottom:8px;opacity:.4;"></i>
        No messages yet.
    </div>
    @endforelse
</div>
@if ($messages->hasPages())
<div class="d-flex justify-content-between">
    <a class="btn btn-soft btn-sm {{ $messages->onFirstPage() ? 'disabled' : '' }}" href="{{ $messages->previousPageUrl() }}">Newer</a>
    <a class="btn btn-soft btn-sm {{ $messages->hasMorePages() ? '' : 'disabled' }}" href="{{ $messages->nextPageUrl() }}">Older</a>
</div>
@endif

@push('js')
<script>
document.getElementById('msgList').addEventListener('click', async e => {
    const btn = e.target.closest('[data-act]'); if (!btn) return;
    const card = btn.closest('.msg-card'), del = btn.dataset.act === 'delete';
    if (del && !confirm('Delete this message?')) return;
    btn.disabled = true;
    const res = await fetch(`/admin/messages/${card.dataset.id}${del ? '' : '/read'}`, {
        method: del ? 'DELETE' : 'PATCH', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
    }).catch(() => null);
    if (!res?.ok) { btn.disabled = false; return; }
    if (card.classList.contains('unread')) {
        const n = document.getElementById('unreadCount');
        n.textContent = Math.max(0, n.textContent - 1);
        card.classList.remove('unread');
    }
    del ? card.remove() : btn.remove();
});
</script>
@endpush
@endsection
