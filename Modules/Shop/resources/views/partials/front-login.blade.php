{{-- Customer sign-in, shared by every storefront theme (same layout as the restaurant login).
     Self-contained: themes use different Bootstrap versions and icon fonts. Needs --primary. --}}
<style>
    .sl-hero { --sl-pale: color-mix(in srgb, var(--primary) 7%, white); --sl-soft: color-mix(in srgb, var(--primary) 25%, white);
               position: relative; overflow: hidden; display: flex; align-items: center; min-height: 600px; padding: 56px 20px;
               background: linear-gradient(135deg, var(--sl-pale) 0%, #fff 50%, var(--sl-pale) 100%); color: #1f2937; }
    .sl-hero *, .sl-hero *::before { box-sizing: border-box; }
    .sl-blob { position: absolute; border-radius: 50%; background: var(--sl-soft); opacity: .45; pointer-events: none; }
    .sl-blob-1 { width: 260px; height: 260px; left: -130px; top: 30px; }
    .sl-blob-2 { width: 220px; height: 220px; right: -110px; top: 20px; }

    .sl-wrap { position: relative; z-index: 1; width: 100%; max-width: 1080px; margin: 0 auto;
               display: grid; grid-template-columns: 1fr 430px; gap: 48px; align-items: center; }
    .sl-intro h1 { font-size: clamp(2rem, 4.5vw, 3.2rem); font-weight: 800; line-height: 1.15; letter-spacing: -.02em; margin: 0 0 14px;
                   color: color-mix(in srgb, var(--primary) 60%, black); }
    .sl-intro p { font-size: 1.25rem; line-height: 1.45; color: #64748b; max-width: 360px; margin: 0 0 18px; }
    .sl-bar { width: 78px; height: 5px; border-radius: 4px; background: var(--primary); margin-bottom: 28px; }
    .sl-art { display: block; width: 340px; max-width: 100%; height: auto; }

    .sl-card { background: #fff; border-radius: 18px; padding: 28px 24px 22px; box-shadow: 0 20px 50px color-mix(in srgb, var(--primary) 14%, transparent); }
    .sl-badge { width: 68px; height: 68px; margin: 0 auto 12px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
                background: var(--sl-pale); color: var(--primary); }
    .sl-card h2 { font-size: 1.6rem; font-weight: 700; text-align: center; margin: 0 0 20px; color: #1f2937; }
    .sl-alert { padding: 10px 14px; border-radius: 10px; font-size: .9rem; margin-bottom: 14px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
    .sl-alert.ok { background: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
    .sl-field { position: relative; margin-bottom: 14px; }
    .sl-field > svg { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #475569; pointer-events: none; }
    .sl-field input { width: 100%; height: 46px; padding: 0 46px; border-radius: 10px; border: 1px solid #dbe1e8; background: #fff; color: #1f2937;
                      font: inherit; font-size: .95rem; outline: none; }
    .sl-field input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 15%, transparent); }
    .sl-field input.bad { border-color: #dc2626; }
    .sl-eye { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); display: flex; padding: 8px; border: 0; background: none; color: #64748b; cursor: pointer; }
    .sl-eye .slash { display: none; }
    .sl-eye[aria-pressed="true"] .slash { display: inline; }
    .sl-remember { display: inline-flex; align-items: center; gap: 8px; margin: 0 0 16px; font-size: .92rem; cursor: pointer; }
    .sl-remember input { width: 16px; height: 16px; margin: 0; accent-color: var(--primary); }
    .sl-btn { width: 100%; height: 48px; border: 0; border-radius: 10px; background: var(--primary); color: #{{ $brand['text'] }};
              font: inherit; font-size: 1rem; font-weight: 600; cursor: pointer; transition: filter .15s; }
    .sl-btn:hover { filter: brightness(.92); }
    .sl-btn:focus-visible, .sl-eye:focus-visible { outline: 3px solid color-mix(in srgb, var(--primary) 45%, transparent); outline-offset: 2px; }
    .sl-foot { border-top: 1px solid #e5e7eb; margin: 18px 12px 0; padding-top: 14px; text-align: center; font-size: .95rem; }
    .sl-foot a { color: var(--primary); font-weight: 600; text-decoration: none; }
    .sl-foot a:hover { text-decoration: underline; }

    @media (max-width: 991px) {
        .sl-hero { min-height: 0; padding: 40px 16px 48px; }
        .sl-wrap { grid-template-columns: minmax(0, 430px); justify-content: center; gap: 28px; }
        .sl-intro { text-align: center; }
        .sl-intro p { margin: 0 auto 14px; font-size: 1.1rem; }
        .sl-bar { margin: 0 auto; }
        .sl-art { display: none; }
    }
</style>

<section class="sl-hero">
    <span class="sl-blob sl-blob-1"></span>
    <span class="sl-blob sl-blob-2"></span>

    <div class="sl-wrap">
        <div class="sl-intro">
            <h1>Welcome back</h1>
            <p>Sign in to {{ $shop->name }} to shop and track your orders.</p>
            <div class="sl-bar"></div>
            @include('shop::partials.store-art', ['class' => 'sl-art'])
        </div>

        <div class="sl-card">
            <div class="sl-badge">
                {{-- Store mark, same as the shop admin login --}}
                <svg width="36" height="36" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M8 18l3-9h26l3 9"/><path d="M8 18c0 3 2.5 5 5.3 5s5.4-2 5.4-5c0 3 2.5 5 5.3 5s5.3-2 5.3-5c0 3 2.6 5 5.4 5S40 21 40 18"/>
                    <path d="M11 23v16h26V23"/><path d="M20 39v-9h8v9"/>
                </svg>
            </div>
            <h2>Sign In</h2>

            @if (session('error') || $errors->any())
                <div class="sl-alert" role="alert">{{ session('error') ?: $errors->first() }}</div>
            @endif
            @if (session('success'))
                <div class="sl-alert ok" role="status">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('shop.front.login.post') }}">
                @csrf
                <div class="sl-field">
                    <input type="email" name="email" class="@error('email') bad @enderror" value="{{ old('email') }}"
                           placeholder="you@example.com" aria-label="Email" required autofocus autocomplete="email">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                </div>
                <div class="sl-field">
                    <input type="password" name="password" id="slPassword" class="@error('password') bad @enderror"
                           placeholder="Password" aria-label="Password" required autocomplete="current-password">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
                    <button type="button" class="sl-eye" aria-label="Show password" aria-pressed="false"
                            onclick="const p=document.getElementById('slPassword'),show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-pressed',show);">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M4 4l16 16"/></svg>
                    </button>
                </div>

                <label class="sl-remember"><input type="checkbox" name="remember" value="1" checked> Remember me</label>

                <button type="submit" class="sl-btn">Sign In</button>
            </form>

            <p class="sl-foot">New here? <a href="{{ route('shop.front.register') }}">Create an account</a></p>
        </div>
    </div>
</section>
