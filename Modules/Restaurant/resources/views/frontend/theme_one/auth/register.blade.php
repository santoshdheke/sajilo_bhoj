@extends('restaurant::frontend.theme_one.component.layout')

@section('content')
    <style>
        .reg-hero {
            position: relative; overflow: hidden; flex: 1 0 auto; padding: 46px 0 70px;
            background:
                radial-gradient(60% 50% at 15% 20%, color-mix(in srgb, var(--primary) 16%, white) 0%, transparent 70%),
                radial-gradient(50% 45% at 90% 75%, color-mix(in srgb, var(--primary) 14%, white) 0%, transparent 70%),
                linear-gradient(160deg, var(--sb-green-pale) 0%, #fff 55%, var(--sb-green-pale) 100%);
        }
        /* soft, out-of-focus shapes behind the card (the "blurred room" look) */
        .reg-hero .bokeh { position: absolute; border-radius: 50%; filter: blur(42px); opacity: .55; pointer-events: none; }
        .reg-hero .bokeh-1 { width: 280px; height: 280px; left: -60px; top: 120px; background: color-mix(in srgb, var(--primary) 22%, white); }
        .reg-hero .bokeh-2 { width: 220px; height: 220px; right: 4%; top: 30px; background: color-mix(in srgb, var(--primary) 30%, white); }
        .reg-hero .bokeh-3 { width: 320px; height: 320px; right: -80px; bottom: -40px; background: color-mix(in srgb, var(--primary) 18%, white); }
        .reg-hero .leaf { position: absolute; color: var(--sb-green-soft); pointer-events: none; }
        .reg-hero .leaf-1 { width: 34px; right: 10%; top: 70px; transform: rotate(35deg); color: color-mix(in srgb, var(--primary) 55%, white); }
        .reg-hero .leaf-2 { width: 54px; left: 6%; bottom: 120px; transform: rotate(-25deg); }
        .reg-hero .container { position: relative; z-index: 1; max-width: 860px; }

        /* heading */
        .reg-intro { text-align: center; margin-bottom: 18px; }
        .reg-intro h1 { position: relative; display: inline-block; font-size: clamp(2rem, 4.6vw, 3.1rem); font-weight: 800; letter-spacing: -.02em;
                        color: var(--sb-green-dark); margin: 0 0 6px; }
        .reg-intro h1 .spark { position: absolute; left: -46px; top: -14px; width: 38px; color: var(--primary); }
        .reg-intro p { color: var(--sb-text); font-size: 1.05rem; margin: 0; }
        .reg-divider { display: flex; align-items: center; justify-content: center; gap: 14px; margin: 14px auto 0; color: var(--sb-green-dark); }
        .reg-divider span { width: 70px; height: 1.5px; background: color-mix(in srgb, var(--primary) 45%, white); }
        .reg-divider i { font-size: 1.3rem; }

        /* card */
        .reg-card { position: relative; background: rgba(255,255,255,.94); backdrop-filter: blur(6px); border-radius: 22px; padding: 46px 30px 22px; margin-top: 46px;
                    box-shadow: 0 24px 60px color-mix(in srgb, var(--primary) 14%, transparent); border: 1px solid color-mix(in srgb, var(--primary) 8%, white); }
        .reg-card .badge-icon { position: absolute; left: 50%; top: -34px; transform: translateX(-50%); width: 68px; height: 68px; border-radius: 50%;
                                display: flex; align-items: center; justify-content: center; font-size: 1.7rem; color: #fff; border: 4px solid #fff;
                                background: linear-gradient(135deg, var(--primary), var(--sb-green-dark)); box-shadow: 0 10px 24px color-mix(in srgb, var(--primary) 30%, transparent); }
        .reg-card h2 { font-size: 2rem; font-weight: 800; color: var(--sb-green-dark); margin: 0; }
        .reg-card .lead-sm { color: color-mix(in srgb, var(--primary) 55%, #555); font-size: .95rem; margin: 2px 0 22px; }

        .reg-card .form-label { display: flex; align-items: center; gap: 8px; font-weight: 700; font-size: .92rem; color: var(--sb-text); margin-bottom: 6px; }
        .reg-card .form-label i { color: var(--primary); font-size: 1rem; width: 18px; text-align: center; }
        .reg-card .form-label .req { color: var(--primary); margin-left: -4px; }
        .reg-card .form-control { height: 46px; border-radius: 10px; border: 1px solid color-mix(in srgb, var(--primary) 18%, white); padding: 0 16px; font-size: .95rem; }
        .reg-card .form-control::placeholder { color: color-mix(in srgb, var(--primary) 45%, white); }
        .reg-card .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 15%, transparent); }
        .reg-card .pass-wrap { position: relative; }
        .reg-card .pass-wrap .form-control { padding-right: 44px; }
        .reg-card .toggle-pass { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); border: 0; background: none; color: color-mix(in srgb, var(--primary) 60%, #666); padding: 6px 8px; }
        .reg-card .invalid-feedback { font-size: .8rem; }

        .reg-card .btn-reg { width: 100%; height: 52px; margin-top: 24px; border: 0; border-radius: 999px; color: #fff; font-weight: 700; font-size: 1.05rem;
                             display: flex; align-items: center; justify-content: center; gap: 10px; transition: .15s;
                             background: linear-gradient(135deg, color-mix(in srgb, var(--primary) 88%, white), var(--sb-green-dark));
                             box-shadow: 0 12px 26px color-mix(in srgb, var(--primary) 30%, transparent); }
        .reg-card .btn-reg:hover { transform: translateY(-1px); filter: brightness(1.05); }
        .reg-card .btn-reg:disabled { opacity: .7; transform: none; }
        .reg-card .btn-reg .bi-arrow-right { transition: transform .15s; }
        .reg-card .btn-reg:hover .bi-arrow-right { transform: translateX(3px); }
        .reg-card .foot { border-top: 1px solid var(--sb-border); margin: 20px 10px 0; padding-top: 14px; text-align: center; font-size: .95rem; color: var(--sb-text); }
        .reg-card .foot a { color: var(--primary); font-weight: 700; text-decoration: underline; text-underline-offset: 4px; margin-left: 4px; }

        @media (max-width: 575px) {
            .reg-hero { padding: 32px 0 56px; }
            .reg-intro h1 .spark { display: none; }
            .reg-card { padding: 44px 18px 18px; }
            .reg-card h2 { font-size: 1.7rem; }
            .reg-hero .leaf { display: none; }
        }
    </style>

    <section class="reg-hero">
        <span class="bokeh bokeh-1"></span>
        <span class="bokeh bokeh-2"></span>
        <span class="bokeh bokeh-3"></span>
        @php $leaf = '<svg viewBox="0 0 40 60" fill="currentColor" aria-hidden="true"><path d="M20 0C5 15 0 30 6 45c3 8 8 13 14 15 6-2 11-7 14-15C40 30 35 15 20 0z"/><path d="M20 8v50" stroke="#fff" stroke-width="1.5" opacity=".6"/></svg>'; @endphp
        <span class="leaf leaf-1">{!! $leaf !!}</span>
        <span class="leaf leaf-2">{!! $leaf !!}</span>

        <div class="container">
            <div class="reg-intro">
                <h1>
                    <svg class="spark" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" aria-hidden="true">
                        <path d="M20 4v9"/><path d="M6 14l7 5"/><path d="M33 12l-6 6"/>
                    </svg>
                    Create an Account
                </h1>
                <p>Join to track your orders and earn loyalty points.</p>
                <div class="reg-divider" aria-hidden="true"><span></span><i class="bi bi-cup-hot-fill"></i><span></span></div>
            </div>

            <div class="reg-card">
                <div class="badge-icon" aria-hidden="true"><i class="bi bi-person-plus-fill"></i></div>
                <h2>Sign Up</h2>
                <p class="lead-sm">Fill in your details to get started</p>

                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('frontend.auth.register') }}" id="regForm">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="regName"><i class="bi bi-person-fill"></i>Full Name <span class="req">*</span></label>
                            <input type="text" id="regName" name="name" class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}" placeholder="Your name" maxlength="255" required autocomplete="name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="regEmail"><i class="bi bi-envelope-fill"></i>Email Address <span class="req">*</span></label>
                            <input type="email" id="regEmail" name="email" class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}" placeholder="you@example.com" maxlength="255" required autocomplete="email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="regPhone"><i class="bi bi-telephone-fill"></i>Phone</label>
                            <input type="tel" id="regPhone" name="phone" class="form-control @error('phone') is-invalid @enderror"
                                   value="{{ old('phone') }}" placeholder="(optional)" maxlength="50" autocomplete="tel">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="regAddress"><i class="bi bi-geo-alt-fill"></i>Address</label>
                            <input type="text" id="regAddress" name="address" class="form-control @error('address') is-invalid @enderror"
                                   value="{{ old('address') }}" placeholder="(optional)" maxlength="255" autocomplete="street-address">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="regPassword"><i class="bi bi-lock-fill"></i>Password <span class="req">*</span></label>
                            <div class="pass-wrap">
                                <input type="password" id="regPassword" name="password" class="form-control @error('password') is-invalid @enderror"
                                       placeholder="At least 8 characters" minlength="8" required autocomplete="new-password">
                                <button type="button" class="toggle-pass" data-toggle-pass="regPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="regPassword2"><i class="bi bi-lock-fill"></i>Confirm Password <span class="req">*</span></label>
                            <div class="pass-wrap">
                                <input type="password" id="regPassword2" name="password_confirmation" class="form-control"
                                       placeholder="Repeat password" minlength="8" required autocomplete="new-password">
                                <button type="button" class="toggle-pass" data-toggle-pass="regPassword2" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-reg" id="regBtn">
                        <i class="bi bi-person-plus-fill"></i><span>Create Account</span><i class="bi bi-arrow-right"></i>
                    </button>
                </form>

                <p class="foot mb-0">Already have an account?<a href="{{ route('frontend.auth.show_login_form') }}">Sign in</a></p>
            </div>
        </div>
    </section>

    <script>
    document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.togglePass), show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });
    // Passwords must match before sending; then show progress on the button.
    document.getElementById('regForm').addEventListener('submit', function (e) {
        var p1 = document.getElementById('regPassword'), p2 = document.getElementById('regPassword2');
        p2.setCustomValidity(p1.value === p2.value ? '' : 'Passwords do not match.');
        if (!this.checkValidity()) { e.preventDefault(); this.reportValidity(); return; }
        var btn = document.getElementById('regBtn');
        btn.disabled = true;
        btn.querySelector('span').textContent = 'Creating your account…';
    });
    document.getElementById('regPassword2').addEventListener('input', function () { this.setCustomValidity(''); });
    </script>
@endsection
