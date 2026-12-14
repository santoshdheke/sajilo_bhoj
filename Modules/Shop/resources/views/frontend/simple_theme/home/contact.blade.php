@extends($theme_path . 'common.layout.master_layout')
@section('title', 'Contact Us - '.$shop->name)

@section('contant')
@include($view_path . 'component.page_head', ['heading' => 'Contact Us'])

<div class="container ip-body">
    <div class="row">
        <div class="col-lg-4 mb-4">
            <h2 class="ip-sub">Get in Touch</h2>
            @foreach (array_filter([
                $shop->phone   ? ['fas fa-phone-alt', 'Phone', $shop->phone, 'tel:'.$shop->phone] : null,
                $shop->email   ? ['far fa-envelope', 'Email', $shop->email, 'mailto:'.$shop->email] : null,
                $shop->address ? ['fas fa-map-marker-alt', 'Address', $shop->address, 'https://www.google.com/maps/search/?api=1&query='.urlencode($shop->name.', '.$shop->address)] : null,
            ]) as [$icon, $label, $text, $href])
                <div class="d-flex mb-4">
                    <span class="ip-img mr-3" style="width:44px;height:44px;flex:none;border-radius:8px;font-size:16px;"><i class="{{ $icon }}"></i></span>
                    <div style="min-width:0;overflow-wrap:anywhere;">
                        <span class="ip-date mb-0">{{ $label }}</span>
                        <a href="{{ $href }}" style="color:#222;font-weight:600;" @if ($label === 'Address') target="_blank" rel="noopener" @endif>{{ $text }}</a>
                    </div>
                </div>
            @endforeach
            @foreach ($socialLinks as $link)
                <a href="{{ $link['url'] }}" target="_blank" rel="noopener" title="{{ $link['label'] }}" class="mr-3" style="color:var(--primary);font-size:20px;"><i class="{{ $link['icon'] }}"></i></a>
            @endforeach
        </div>
        <div class="col-lg-8">
            <h2 class="ip-sub mb-2">Send Us a Message</h2>
            <p class="ip-text">Give a phone number or an email so we can reply.</p>
            <form method="POST" action="{{ route('shop.front.contact.send') }}">
                @csrf
                <div class="form-group"><label for="cName">Name *</label>
                    <input id="cName" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name', $customer?->name) }}" maxlength="100" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label for="cPhone">Phone</label>
                        <input id="cPhone" class="form-control @error('phone') is-invalid @enderror" type="tel" name="phone" value="{{ old('phone', $customer?->phone_number) }}" maxlength="20">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="form-group col-md-6"><label for="cEmail">Email</label>
                        <input id="cEmail" class="form-control @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email', $customer?->email) }}" maxlength="100">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                </div>
                <div class="form-group"><label for="cSubject">Subject</label>
                    <input id="cSubject" class="form-control @error('subject') is-invalid @enderror" name="subject" value="{{ old('subject') }}" maxlength="150">
                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="form-group"><label for="cMessage">Message *</label>
                    <textarea id="cMessage" class="form-control @error('message') is-invalid @enderror" name="message" rows="5" maxlength="3000" required>{{ old('message') }}</textarea>
                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <button class="btn-primary-own">Send Message</button>
            </form>
        </div>
    </div>
</div>
@endsection
