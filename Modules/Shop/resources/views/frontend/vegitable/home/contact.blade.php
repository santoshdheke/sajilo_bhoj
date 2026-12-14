@extends($theme_path . 'common.layout.master_layout')
@section('title', 'Contact Us - '.$shop->name)
@section('hide_flash', 1) {{-- errors are shown next to the fields --}}

@section('contant')
@include($view_path . 'component.page_head', ['heading' => 'Contact Us'])

<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-4">Get in Touch</h2>
                    @foreach (array_filter([
                        $shop->phone   ? ['bi-telephone-fill', 'Phone', $shop->phone, 'tel:'.$shop->phone] : null,
                        $shop->email   ? ['bi-envelope-fill', 'Email', $shop->email, 'mailto:'.$shop->email] : null,
                        $shop->address ? ['bi-geo-alt-fill', 'Address', $shop->address, 'https://www.google.com/maps/search/?api=1&query='.urlencode($shop->name.', '.$shop->address)] : null,
                    ]) as [$icon, $label, $text, $href])
                        <div class="d-flex gap-3 mb-4">
                            <span class="rounded-3 bg-brand-soft text-brand d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;"><i class="bi {{ $icon }}"></i></span>
                            <div class="text-break">
                                <div class="small text-muted">{{ $label }}</div>
                                <a href="{{ $href }}" class="fw-semibold text-dark text-decoration-none" @if ($label === 'Address') target="_blank" rel="noopener" @endif>{{ $text }}</a>
                            </div>
                        </div>
                    @endforeach
                    @if ($socialLinks)
                        <div class="small text-muted mb-2">Follow us</div>
                        <div class="d-flex flex-wrap gap-3 fs-4">
                            @foreach ($socialLinks as $link)
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener" title="{{ $link['label'] }}" class="text-brand"><i class="bi {{ $link['bi'] }}"></i></a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-1">Send Us a Message</h2>
                    <p class="text-secondary small mb-4">Give a phone number or an email so we can reply.</p>
                    <form method="POST" action="{{ route('shop.front.contact.send') }}" class="row g-3">
                        @csrf
                        <div class="col-12"><label class="form-label fw-semibold" for="cName">Name <span class="text-danger">*</span></label>
                            <input id="cName" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name', $customer?->name) }}" maxlength="100" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6"><label class="form-label fw-semibold" for="cPhone">Phone</label>
                            <input id="cPhone" class="form-control @error('phone') is-invalid @enderror" type="tel" name="phone" value="{{ old('phone', $customer?->phone_number) }}" maxlength="20">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6"><label class="form-label fw-semibold" for="cEmail">Email</label>
                            <input id="cEmail" class="form-control @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email', $customer?->email) }}" maxlength="100">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-12"><label class="form-label fw-semibold" for="cSubject">Subject</label>
                            <input id="cSubject" class="form-control @error('subject') is-invalid @enderror" name="subject" value="{{ old('subject') }}" maxlength="150">
                            @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-12"><label class="form-label fw-semibold" for="cMessage">Message <span class="text-danger">*</span></label>
                            <textarea id="cMessage" class="form-control @error('message') is-invalid @enderror" name="message" rows="5" maxlength="3000" required>{{ old('message') }}</textarea>
                            @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-12"><button class="btn btn-brand px-4"><i class="bi bi-send-fill me-1"></i> Send Message</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
