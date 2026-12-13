<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create your restaurant - SajiloBhoj</title>
    @include('restaurant::partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    @php
        $color    = old('theme_color', '#198754');
        $presets  = ['#198754', '#22c55e', '#f59e0b', '#2563eb', '#ec4899', '#8b5cf6', '#1e3a8a', '#64748b'];
    @endphp
    <style>:root { --primary: {{ $color }}; }</style>
    @include('restaurant::partials.auth-split.styles')
    <style>
        .otp-row { display: flex; gap: 8px; }
        .otp-row .ws-field { flex: 1; min-width: 0; }
        .otp-btn { border: 0; border-radius: 12px; padding: 0 16px; font-weight: 600; white-space: nowrap; background: color-mix(in srgb, var(--primary) 12%, white); color: var(--primary); }
        .otp-btn:disabled { opacity: .55; }
        .otp-msg { font-size: .82rem; margin-top: 6px; }
        .otp-msg:empty { display: none; }
        .otp-ok { color: #16a34a; font-weight: 600; }
        .ws-submit:disabled { opacity: .55; cursor: not-allowed; transform: none; }
        .ws-secure { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 18px; font-size: .85rem; color: #5b6660; }
        .ws-secure i { color: var(--primary); }
    </style>
</head>

<body>
    @include('restaurant::partials.auth-split.decor')

    <main class="ws-card">
        @include('restaurant::partials.auth-split.side', ['note' => '<i class="bi bi-globe2"></i>No workspace at <strong>' . e($host) . '</strong> yet'])

        {{-- ── Right: sign-up form ── --}}
        <section class="ws-form">
            <form action="{{ route('restaurant.register.store') }}" method="POST" novalidate>
                @csrf
                <div class="eyebrow">Get Started</div>
                <h2>Create your workspace</h2>
                <p class="signin">Your kitchen, your menu, your way. Let's cook up something delicious together. We'll verify your email first <i class="bi bi-heart-fill" style="color: var(--primary)"></i></p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="company_name">Company name</label>
                        <div class="ws-field"><i class="bi bi-building"></i>
                            <input class="form-control @error('company_name') is-invalid @enderror" type="text" id="company_name" name="company_name"
                                   value="{{ old('company_name') }}" placeholder="The Green Fork" required autocomplete="organization">
                        </div>
                        @error('company_name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="owner_name">Your name</label>
                        <div class="ws-field"><i class="bi bi-person"></i>
                            <input class="form-control @error('owner_name') is-invalid @enderror" type="text" id="owner_name" name="owner_name"
                                   value="{{ old('owner_name') }}" placeholder="Owner full name" required autocomplete="name">
                        </div>
                        @error('owner_name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="owner_email">Email</label>
                        <div class="otp-row">
                            <div class="ws-field"><i class="bi bi-envelope"></i>
                                <input class="form-control @error('owner_email') is-invalid @enderror" type="email" id="owner_email" name="owner_email"
                                       value="{{ old('owner_email') }}" placeholder="owner@restaurant.com" required autocomplete="email">
                            </div>
                            <button type="button" class="otp-btn" id="sendOtp">Send code</button>
                        </div>
                        <div class="otp-msg text-danger" id="sendMsg" role="status">@error('owner_email'){{ $message }}@enderror</div>
                    </div>
                    <div class="col-12 d-none" id="otpBlock">
                        <label class="form-label" for="otp">Verification code</label>
                        <div class="otp-row">
                            <div class="ws-field"><i class="bi bi-shield-check"></i>
                                <input class="form-control" type="text" id="otp" inputmode="numeric" maxlength="6" placeholder="6-digit code" autocomplete="one-time-code">
                            </div>
                            <button type="button" class="otp-btn" id="verifyOtp">Verify</button>
                        </div>
                        <div class="otp-msg" id="verifyMsg" role="status"></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password">Password</label>
                        <div class="ws-field"><i class="bi bi-lock"></i>
                            <input class="form-control @error('password') is-invalid @enderror" type="password" id="password" name="password"
                                   placeholder="8+ characters" required autocomplete="new-password">
                        </div>
                        @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirmation">Confirm password</label>
                        <div class="ws-field"><i class="bi bi-lock"></i>
                            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation"
                                   placeholder="Repeat password" required autocomplete="new-password">
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label d-block">Brand color</label>
                        <input type="hidden" name="theme_color" id="theme_color" value="{{ $color }}">
                        <div class="ws-colors" role="radiogroup" aria-label="Brand color">
                            @foreach ($presets as $p)
                                <button type="button" class="ws-color" data-color="{{ $p }}" style="background: {{ $p }}" role="radio" aria-label="{{ $p }}"></button>
                            @endforeach
                            <label class="ws-color ws-color-custom" title="Custom colour" aria-label="Custom colour">
                                <input type="color" id="theme_color_custom" value="{{ $color }}">
                            </label>
                        </div>
                        @error('theme_color')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>

                <button class="ws-submit" type="submit" id="submitBtn" disabled>Create workspace <i class="bi bi-arrow-right"></i></button>
                <div class="ws-secure"><i class="bi bi-info-circle"></i><span id="submitHint">Verify your email to continue</span></div>
            </form>
        </section>
    </main>

    <script>
    (function () {
        var hidden = document.getElementById('theme_color'), custom = document.getElementById('theme_color_custom'),
            swatches = document.querySelectorAll('.ws-color[data-color]'), customBox = document.querySelector('.ws-color-custom');

        // Pick a brand colour: recolours the whole page (chef included) and fills the form field.
        function setColor(hex) {
            hex = hex.toLowerCase();
            hidden.value = hex;
            document.documentElement.style.setProperty('--primary', hex);
            var matched = false;
            swatches.forEach(function (b) {
                var on = b.dataset.color.toLowerCase() === hex;
                b.classList.toggle('active', on); b.setAttribute('aria-checked', on ? 'true' : 'false');
                matched = matched || on;
            });
            customBox.classList.toggle('active', !matched);
            customBox.style.background = matched ? '' : hex;
        }
        swatches.forEach(function (b) { b.addEventListener('click', function () { setColor(b.dataset.color); }); });
        custom.addEventListener('input', function () { setColor(custom.value); });
        setColor(hidden.value);
    })();

    // Email verification: send a code, check it, then allow the form to be submitted.
    (function () {
        var $ = function (id) { return document.getElementById(id); };
        var csrf = document.querySelector('input[name="_token"]').value;
        var email = $('owner_email'), otp = $('otp'), sendBtn = $('sendOtp'), verifyBtn = $('verifyOtp'), verifiedFor = null, timer = null;

        function msg(id, text, ok) {
            $(id).textContent = text || '';
            $(id).className = 'otp-msg ' + (ok ? 'otp-ok' : 'text-danger');
        }
        function post(url, body) {
            return fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify(body)
            }).then(function (r) {
                return r.json().catch(function () { return {}; }).then(function (d) {
                    return { ok: r.ok, message: d.message || 'Something went wrong. Please try again.' };
                });
            }).catch(function () { return { ok: false, message: 'Could not connect. Please try again.' }; });
        }
        function setVerified(addr) {
            verifiedFor = addr;
            $('submitBtn').disabled = !addr;
            $('submitHint').textContent = addr ? 'Email verified. You can create your workspace.' : 'Verify your email to continue';
        }
        function resetCode() {
            setVerified(null);
            otp.value = ''; otp.disabled = false; verifyBtn.disabled = false;
            msg('verifyMsg', '');
        }
        function cooldown(seconds) {
            clearInterval(timer);
            sendBtn.disabled = true; sendBtn.textContent = 'Resend (' + seconds + ')';
            timer = setInterval(function () {
                if (--seconds > 0) { sendBtn.textContent = 'Resend (' + seconds + ')'; return; }
                clearInterval(timer); sendBtn.disabled = false; sendBtn.textContent = 'Resend';
            }, 1000);
        }

        // Back from a validation error with an email that was already verified: no new code needed.
        @if (old('owner_email') && $verifiedEmail === old('owner_email'))
            setVerified(@json(old('owner_email')));
            if (!$('sendMsg').textContent) msg('sendMsg', '✓ Email verified', true);
        @endif

        function send() {
            var addr = email.value.trim();
            if (!addr) { msg('sendMsg', 'Enter your email first.'); return; }
            sendBtn.disabled = true; msg('sendMsg', 'Sending...', true);
            post(@json(route('restaurant.register.send_otp')), { owner_email: addr, owner_name: $('owner_name').value.trim() }).then(function (d) {
                msg('sendMsg', d.message, d.ok);
                if (!d.ok) { sendBtn.disabled = false; return; }
                resetCode(); $('otpBlock').classList.remove('d-none'); otp.focus(); cooldown(15);
            });
        }
        function verify() {
            var addr = email.value.trim();
            if (verifyBtn.disabled) return;
            verifyBtn.disabled = true;
            post(@json(route('restaurant.register.verify_otp')), { owner_email: addr, otp: otp.value.trim() }).then(function (d) {
                if (email.value.trim() !== addr) { verifyBtn.disabled = false; return; }
                msg('verifyMsg', d.ok ? '✓ Email verified' : d.message, d.ok);
                if (d.ok) { setVerified(addr); otp.disabled = true; } else { verifyBtn.disabled = false; }
            });
        }
        sendBtn.addEventListener('click', send);
        verifyBtn.addEventListener('click', verify);
        // Enter in these fields sends / checks the code instead of submitting the form.
        otp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); verify(); } });
        email.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !verifiedFor) { e.preventDefault(); if (!sendBtn.disabled) send(); }
        });

        // Changing the email after verifying needs a new code.
        email.addEventListener('input', function () {
            if (verifiedFor && email.value.trim() !== verifiedFor) { resetCode(); msg('sendMsg', ''); }
        });
    })();
    </script>
</body>

</html>
