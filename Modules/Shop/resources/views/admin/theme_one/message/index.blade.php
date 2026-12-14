@extends('shop::admin.theme_one.component.layout')
@section('title', 'Messages')

@section('content')
<div class="page-head mb-4">
    <div class="page-title mb-0"><h2>Messages</h2><p>Sent from your store's <a href="{{ route('shop.front.contact') }}" target="_blank">Contact page</a>.</p></div>
</div>

<div class="card-soft table-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>From</th><th>Message</th><th>Received</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($messages as $message)
                        <tr>
                            <td><span class="fw-semibold">{{ $message->name }}</span>
                                @if ($message->phone)<div class="small"><a href="tel:{{ $message->phone }}">{{ $message->phone }}</a></div>@endif
                                @if ($message->email)<div class="small"><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></div>@endif</td>
                            <td style="min-width:260px;max-width:520px;overflow-wrap:anywhere;">@if ($message->subject)<div class="fw-semibold">{{ $message->subject }}</div>@endif{!! nl2br(e($message->message)) !!}</td>
                            <td class="text-nowrap" title="{{ \Modules\Shop\Support\LocalTime::format($message->created_at, 'd M Y, H:i') }}">{{ $message->created_at->diffForHumans() }}</td>
                            <td><span class="pill {{ $message->read_at ? 'pill-gray' : 'pill-amber' }}">{{ $message->read_at ? 'Read' : 'New' }}</span></td>
                            <td><div class="d-flex gap-1">
                                <form method="POST" action="{{ route('shop.admin.message.read', $message) }}">@csrf @method('PUT')<button class="tbl-action view" title="{{ $message->read_at ? 'Mark as unread' : 'Mark as read' }}"><i class="bi {{ $message->read_at ? 'bi-envelope' : 'bi-envelope-open' }}"></i></button></form>
                                <form method="POST" action="{{ route('shop.admin.message.destroy', $message) }}" data-confirm="Delete this message?">@csrf @method('DELETE')<button class="tbl-action del" title="Delete"><i class="bi bi-trash"></i></button></form>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-row"><i class="bi bi-envelope"></i>No messages yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($messages->hasPages())<div class="p-3">{{ $messages->links('pagination::bootstrap-5') }}</div>@endif
    </div>
</div>
@endsection
