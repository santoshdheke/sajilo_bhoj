<x-school::layouts.auth title="Register your school" :wide="true">
    <span class="sms-drawer__logo sms-auth__logo">{{ strtoupper(mb_substr($domain, 0, 1)) }}</span>
    <h1 class="sms-auth__title">Register your school</h1>
    <p class="sms-auth__subtitle">
        <strong>{{ $domain }}</strong> isn't registered yet. Sign up to claim it for your school — you'll be its first administrator.
    </p>

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form action="{{ route('school.register.store') }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf

        <div class="sms-nav__label px-0 pt-0">School</div>
        <div class="row g-3 mb-4">
            <div class="col-12">
                <label for="school_name" class="form-label">School name</label>
                <input type="text" id="school_name" name="school_name" class="form-control @error('school_name') is-invalid @enderror"
                    value="{{ old('school_name') }}" required autofocus>
                @error('school_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-5">
                <label for="phone" class="form-label">Phone</label>
                <input type="text" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}">
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-7">
                <label for="address" class="form-label">Address</label>
                <input type="text" id="address" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address') }}">
                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-7">
                <label for="principal_name" class="form-label">Principal's name <span class="text-muted">(optional)</span></label>
                <input type="text" id="principal_name" name="principal_name" class="form-control @error('principal_name') is-invalid @enderror" value="{{ old('principal_name') }}">
                @error('principal_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-5">
                <label for="established_year" class="form-label">Established year, B.S. <span class="text-muted">(optional)</span></label>
                <input type="text" id="established_year" name="established_year" class="form-control @error('established_year') is-invalid @enderror" value="{{ old('established_year') }}" inputmode="numeric" maxlength="4" placeholder="2055">
                @error('established_year')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="pan_number" class="form-label">PAN number <span class="text-muted">(optional)</span></label>
                <input type="text" id="pan_number" name="pan_number" class="form-control @error('pan_number') is-invalid @enderror" value="{{ old('pan_number') }}" inputmode="numeric" maxlength="9">
                @error('pan_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="registration_number" class="form-label">Registration no. <span class="text-muted">(optional)</span></label>
                <input type="text" id="registration_number" name="registration_number" class="form-control @error('registration_number') is-invalid @enderror" value="{{ old('registration_number') }}">
                @error('registration_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label for="logo" class="form-label">School logo <span class="text-muted">(optional)</span></label>
                <input type="file" id="logo" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">JPG, PNG or WebP, up to 2 MB.</div>
            </div>
        </div>

        <div class="sms-nav__label px-0 pt-0">Administrator</div>
        <div class="row g-3 mb-4">
            <div class="col-md-12">
                <label for="admin_name" class="form-label">Your name</label>
                <input type="text" id="admin_name" name="admin_name" class="form-control @error('admin_name') is-invalid @enderror"
                    value="{{ old('admin_name') }}" required autocomplete="name">
                @error('admin_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-12">
                <label for="admin_email" class="form-label">Email</label>
                <div class="d-flex gap-2">
                    <input type="email" id="admin_email" name="admin_email" class="form-control @error('admin_email') is-invalid @enderror"
                        value="{{ old('admin_email') }}" required autocomplete="username">
                    <button type="button" id="sendOtp" class="btn btn-outline-primary text-nowrap">Send code</button>
                </div>
                <div id="sendMsg" class="small mt-1 text-danger" role="status">@error('admin_email'){{ $message }}@enderror</div>
            </div>
            <div class="col-12 d-none" id="otpBlock">
                <label for="otp" class="form-label">Verification code</label>
                <div class="d-flex gap-2">
                    <input type="text" id="otp" class="form-control" inputmode="numeric" maxlength="6" placeholder="6-digit code" autocomplete="one-time-code">
                    <button type="button" id="verifyOtp" class="btn btn-outline-primary text-nowrap">Verify</button>
                </div>
                <div id="verifyMsg" class="small mt-1" role="status"></div>
            </div>
            <div class="col-md-6">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror"
                    required autocomplete="new-password">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="password_confirmation" class="form-label">Confirm password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password">
            </div>
        </div>

        <button type="submit" id="submitBtn" class="btn btn-primary w-100 py-2" disabled>Register school</button>
        <p class="small text-center mt-2 mb-0" id="submitHint">Verify your email to continue</p>
    </form>

    <script>
    // Email verification: send a code, check it, then allow the form to be submitted.
    (function () {
        var $ = function (id) { return document.getElementById(id); };
        var csrf = document.querySelector('input[name="_token"]').value;
        var email = $('admin_email'), otp = $('otp'), sendBtn = $('sendOtp'), verifyBtn = $('verifyOtp'), verifiedFor = null, timer = null;

        function msg(id, text, ok) {
            $(id).textContent = text || '';
            $(id).className = 'small mt-1 ' + (ok ? 'text-success' : 'text-danger');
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
            $('submitHint').textContent = addr ? 'Email verified. You can register your school.' : 'Verify your email to continue';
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
        @if (old('admin_email') && $verifiedEmail === old('admin_email'))
            setVerified(@json(old('admin_email')));
            if (!$('sendMsg').textContent) msg('sendMsg', '✓ Email verified', true);
        @endif

        function send() {
            var addr = email.value.trim();
            if (!addr) { msg('sendMsg', 'Enter your email first.'); return; }
            sendBtn.disabled = true; msg('sendMsg', 'Sending...', true);
            post(@json(route('school.register.send_otp')), { admin_email: addr, admin_name: $('admin_name').value.trim() }).then(function (d) {
                msg('sendMsg', d.message, d.ok);
                if (!d.ok) { sendBtn.disabled = false; return; }
                resetCode(); $('otpBlock').classList.remove('d-none'); otp.focus(); cooldown(15);
            });
        }
        function verify() {
            var addr = email.value.trim();
            if (verifyBtn.disabled) return;
            verifyBtn.disabled = true;
            post(@json(route('school.register.verify_otp')), { admin_email: addr, otp: otp.value.trim() }).then(function (d) {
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
</x-school::layouts.auth>
