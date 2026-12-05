@extends('restaurant::frontend.theme_one.account.layout')

@section('account')
<div class="ac-card">
    <div class="ac-card-head"><h2><i class="bi bi-shield-lock"></i>Change password</h2><span class="text-muted small">At least 8 characters</span></div>
    <div class="ac-card-body">
        @if ($errors->any())
            <div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('frontend.account.password.update') }}" class="ac-form" style="max-width: 460px;">
            @csrf
            @method('PUT')
            @foreach ([['current_password', 'pwCurrent', 'Current password', 'current-password'], ['password', 'pwNew', 'New password', 'new-password'], ['password_confirmation', 'pwConfirm', 'Confirm new password', 'new-password']] as [$name, $id, $label, $ac])
                <div class="mb-3">
                    <label class="form-label" for="{{ $id }}"><i class="bi {{ $name === 'current_password' ? 'bi-key-fill' : 'bi-lock-fill' }}"></i>{{ $label }}</label>
                    <div class="pass-wrap">
                        <input type="password" id="{{ $id }}" name="{{ $name }}" class="form-control @error($name) is-invalid @enderror" {{ $name !== 'current_password' ? 'minlength=8' : '' }} required autocomplete="{{ $ac }}">
                        <button type="button" class="toggle-pass" data-toggle-pass="{{ $id }}" aria-label="Show password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
            @endforeach
            <button type="submit" class="ac-btn mt-2"><i class="bi bi-shield-check"></i>Update password</button>
        </form>
    </div>
</div>
@endsection
