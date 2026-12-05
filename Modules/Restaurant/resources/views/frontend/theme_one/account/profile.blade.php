@extends('restaurant::frontend.theme_one.account.layout')

@section('account')
<div class="ac-card">
    <div class="ac-card-head"><h2><i class="bi bi-person-gear"></i>Profile details</h2><span class="text-muted small">Used for your orders and bookings</span></div>
    <div class="ac-card-body">
        @if ($errors->any())
            <div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('frontend.account.profile.update') }}" class="ac-form">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="pfName"><i class="bi bi-person-fill"></i>Full Name <span style="color: var(--primary);">*</span></label>
                    <input type="text" id="pfName" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $customer->name) }}" maxlength="255" required autocomplete="name">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pfEmail"><i class="bi bi-envelope-fill"></i>Email Address <span style="color: var(--primary);">*</span></label>
                    <input type="email" id="pfEmail" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $customer->email) }}" maxlength="255" required autocomplete="email">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pfPhone"><i class="bi bi-telephone-fill"></i>Phone</label>
                    <input type="tel" id="pfPhone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $customer->phone) }}" maxlength="50" placeholder="(optional)" autocomplete="tel">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pfAddress"><i class="bi bi-geo-alt-fill"></i>Delivery Address</label>
                    <input type="text" id="pfAddress" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address', $customer->address) }}" maxlength="255" placeholder="(optional)" autocomplete="street-address">
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="ac-btn"><i class="bi bi-check-lg"></i>Save changes</button>
                <a href="{{ route('frontend.account.index') }}" class="ac-btn ghost">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
