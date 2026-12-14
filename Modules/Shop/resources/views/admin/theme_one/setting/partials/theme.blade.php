@php
    $hexOf        = fn ($field, $default) => '#'.strtolower(ltrim(old($field, $settings->$field ?: $default), '#'));
    $currentColor = $hexOf('logo_color', 'f97316');
    $presets      = ['#198754', '#0f766e', '#2563eb', '#4f46e5', '#7c3aed', '#c026d3', '#e91e8c', '#dc2626', '#f97316', '#b45309', '#8b5e34', '#111827'];
    $currentTheme = old('theme', \Modules\Shop\Support\Storefront::theme());
@endphp

<div class="card-soft mb-3">
    <div class="card-body">
        <h5 class="mb-1">Select theme</h5>
        <p class="text-secondary mb-4">The design of your online store. Pick one to see it in the preview below, then click <strong>Save Settings</strong> to use it.</p>
        <div class="row g-3" role="radiogroup" aria-label="Store theme">
            @foreach (\Modules\Shop\Support\Storefront::THEMES as $key => $label)
                @php [$name, $about] = array_pad(explode(' (', rtrim($label, ')'), 2), 2, ''); @endphp
                <div class="col-sm-6 col-xl-4">
                    <label class="theme-card">
                        <input type="radio" name="theme" value="{{ $key }}" @checked($currentTheme === $key)>
                        <svg viewBox="0 0 320 180" aria-hidden="true">
                            <rect width="320" height="180" fill="#f6f7fb"/>
                            @if ($key === 'simple_theme')
                                <rect width="320" height="10" class="tc-main"/><rect y="10" width="320" height="22" fill="#fff"/>
                                <rect x="14" y="18" width="44" height="7" rx="3" class="tc-main"/>
                                @foreach ([110, 146, 182] as $x)<rect x="{{ $x }}" y="19" width="26" height="5" rx="2" fill="#cbd5e1"/>@endforeach
                                <rect y="32" width="320" height="76" class="tc-dark"/>
                                <rect x="20" y="52" width="110" height="10" rx="3" fill="#fff"/><rect x="20" y="68" width="78" height="6" rx="3" fill="#fff" opacity=".6"/>
                                <rect x="20" y="82" width="48" height="13" rx="2" class="tc-main"/>
                                @foreach ([14, 89, 164, 239] as $x)<rect x="{{ $x }}" y="120" width="67" height="60" rx="3" fill="#fff"/><rect x="{{ $x }}" y="120" width="67" height="40" rx="3" fill="#e5e7eb"/><rect x="{{ $x + 6 }}" y="166" width="36" height="5" rx="2" class="tc-main"/>@endforeach
                            @elseif ($key === 'theme_three')
                                <rect width="320" height="26" fill="#fff"/>
                                <rect x="14" y="9" width="46" height="8" rx="3" class="tc-main"/><rect x="92" y="7" width="126" height="12" rx="6" fill="#eef2f7"/><rect x="200" y="7" width="18" height="12" rx="6" class="tc-main"/>
                                <rect x="10" y="28" width="300" height="13" rx="3" class="tc-main"/>
                                <rect y="43" width="320" height="56" class="tc-main" opacity=".1"/><ellipse cx="250" cy="72" rx="62" ry="27" class="tc-main" opacity=".2"/>
                                <rect x="18" y="54" width="92" height="8" rx="3" fill="#1f2937"/><rect x="18" y="66" width="66" height="8" rx="3" class="tc-main"/><rect x="18" y="81" width="40" height="11" rx="5" class="tc-main"/>
                                <rect x="236" y="55" width="30" height="34" rx="2" class="tc-main"/><rect x="214" y="69" width="20" height="20" rx="2" fill="#d9a066"/>
                                @foreach ([10, 61, 112, 163, 214, 265] as $x)<rect x="{{ $x }}" y="104" width="45" height="20" rx="3" fill="#e9edf2"/>@endforeach
                                @foreach ([10, 72, 134, 196, 258] as $x)<rect x="{{ $x }}" y="130" width="52" height="30" rx="3" fill="#fff" stroke="#e5e7eb"/><rect x="{{ $x + 3 }}" y="133" width="13" height="5" rx="2" fill="#dc2626"/>@endforeach
                                <rect x="10" y="165" width="300" height="15" rx="3" class="tc-dark"/><rect x="190" y="165" width="120" height="15" rx="3" fill="#fde9b8"/>
                            @else
                                <rect width="320" height="9" class="tc-dark"/><rect y="9" width="320" height="24" fill="#fff"/>
                                <rect x="14" y="17" width="40" height="8" rx="3" fill="#475569"/><rect x="90" y="15" width="130" height="12" rx="3" fill="#eef2f7"/><rect x="194" y="15" width="26" height="12" rx="3" class="tc-main"/>
                                <rect y="33" width="320" height="14" class="tc-main"/>
                                <rect x="14" y="56" width="64" height="68" rx="3" fill="#fff"/><rect x="14" y="56" width="64" height="11" rx="3" class="tc-main"/>
                                @foreach ([75, 86, 97, 108] as $y)<rect x="20" y="{{ $y }}" width="44" height="4" rx="2" fill="#cbd5e1"/>@endforeach
                                <rect x="84" y="56" width="160" height="68" rx="3" class="tc-dark"/><rect x="96" y="72" width="76" height="9" rx="3" fill="#fff"/><rect x="96" y="92" width="44" height="13" rx="6" class="tc-main"/>
                                <rect x="250" y="56" width="56" height="68" rx="3" fill="#fff"/><rect x="250" y="56" width="56" height="11" rx="3" class="tc-main"/>
                                @foreach ([14, 64, 114, 164, 214, 264] as $x)<rect x="{{ $x }}" y="134" width="42" height="46" rx="3" fill="#fff"/><circle cx="{{ $x + 21 }}" cy="152" r="10" class="tc-main" opacity=".25"/>@endforeach
                            @endif
                        </svg>
                        <span class="theme-card-text">
                            <span><strong>{{ $name }}</strong>@if ($settings->theme === $key)<span class="pill pill-green ms-2">In use</span>@endif
                                <small class="d-block text-secondary">{{ ucfirst($about) }}</small></span>
                            <i class="bi bi-check-circle-fill"></i>
                        </span>
                    </label>
                </div>
            @endforeach
        </div>
        @error('theme')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
    </div>
</div>

<div class="card-soft">
    <div class="card-body">
        <h5 class="mb-1">Colour</h5>
        <p class="text-secondary mb-4">One colour for your dashboard and your whole online store: buttons, menu bar, top bar, footer and links all follow it. Click <strong>Save Settings</strong> to keep it.</p>

        <div class="row g-4 align-items-start">
            <div class="col-12">
                <div class="brand-color-card">
                    <div class="brand-color-label"><i class="bi bi-palette"></i>Theme colour</div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <label class="color-swatch" id="themeSwatch" style="background: {{ $currentColor }};" title="Choose colour">
                            <input type="color" id="themePicker" value="{{ $currentColor }}" aria-label="Choose brand colour">
                        </label>
                        <div class="flex-grow-1">
                            <input type="text" name="logo_color" id="themeHex" maxlength="7"
                                   class="form-control color-hex-input @error('logo_color') is-invalid @enderror"
                                   value="{{ $currentColor }}" pattern="^#[0-9A-Fa-f]{6}$" aria-label="Hex colour code">
                            @error('logo_color')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="brand-color-label mb-2">Presets</div>
                    <div class="color-presets">
                        @foreach ($presets as $p)
                            <button type="button" class="color-preset" data-color="{{ $p }}" style="background: {{ $p }};" title="{{ $p }}" aria-label="Use {{ $p }}"></button>
                        @endforeach
                    </div>
                    <div class="d-flex align-items-center gap-2 mt-3 small text-secondary">
                        <span id="themeChanged" class="d-none"><i class="bi bi-dot text-warning" style="font-size:1.4rem;vertical-align:-6px;"></i>Previewing — not saved yet</span>
                        <button type="button" class="btn btn-link btn-sm p-0 d-none" id="themeUndo">Undo changes</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card-soft mt-3">
    <div class="card-body">
        <h5 class="mb-1">Font &amp; announcement</h5>
        <p class="text-secondary mb-4">The font and the top message of your online store.</p>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label fw-semibold mb-1">Font</label>
                <select class="form-select" name="font_family" id="font_family">
                    @foreach (\Modules\Shop\Models\ShopSetting::FONTS as $font)<option value="{{ $font }}" @selected(old('font_family', $settings->font_family) === $font)>{{ $font }}</option>@endforeach
                </select></div>
            <div class="col-12"><label class="form-label fw-semibold mb-1">Announcement bar</label>
                <input class="form-control" name="announcement" value="{{ old('announcement', $settings->announcement) }}" maxlength="255" placeholder="Free delivery across Nepal • Easy 7-day returns"></div>
        </div>
    </div>
</div>

<div class="card-soft mt-3">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h5 class="mb-0">Live preview — Home page</h5>
                <small class="text-secondary">Your real store, redrawn as you pick a theme, colour or font — scroll inside to see the whole page. Nothing is saved until you click Save Settings.</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="tp-devices" role="group" aria-label="Preview size">
                    <button type="button" class="active" data-device="desktop"><i class="bi bi-display me-1"></i>Desktop</button>
                    <button type="button" data-device="mobile"><i class="bi bi-phone me-1"></i>Mobile</button>
                </div>
                <a href="{{ route('shop.front.home') }}" target="_blank" rel="noopener" class="btn btn-sm theme-reset-btn"><i class="bi bi-box-arrow-up-right me-1"></i>Open website</a>
            </div>
        </div>
        <div class="tp-stage" id="tpStage">
            <div class="tp-frame" id="tpFrame">
                <div class="tp-bar"><span></span><span></span><span></span><em>{{ request()->getHost() }}</em></div>
                <div class="tp-viewport" id="tpViewport">
                    <iframe id="tpIframe" src="{{ route('shop.front.home', ['preview_theme' => $currentTheme]) }}" title="Home page preview (scroll to explore)" loading="lazy"></iframe>
                    <div class="tp-loading" id="tpLoading"><span class="spinner-border spinner-border-sm me-2"></span>Loading preview…</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .theme-card { display: block; height: 100%; border: 2px solid var(--line, #e5e7eb); border-radius: 16px; overflow: hidden; background: #fff; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
    .theme-card:hover { border-color: color-mix(in srgb, var(--primary) 50%, white); }
    .theme-card input { position: absolute; opacity: 0; pointer-events: none; }
    .theme-card svg { display: block; width: 100%; height: auto; border-bottom: 1px solid #eef0f3; }
    .theme-card .tc-main { fill: var(--primary); }
    .theme-card .tc-dark { fill: color-mix(in srgb, var(--primary) 42%, black); }
    .theme-card-text { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 14px; }
    .theme-card-text > i { font-size: 1.3rem; color: var(--primary); visibility: hidden; }
    .theme-card:has(input:checked) { border-color: var(--primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 18%, transparent); }
    .theme-card:has(input:checked) .theme-card-text > i { visibility: visible; }
    .theme-card:has(input:focus-visible) { outline: 3px solid color-mix(in srgb, var(--primary) 45%, transparent); outline-offset: 2px; }
    .brand-color-card .color-presets { gap: 12px; }
    .tp-devices { display: inline-flex; background: color-mix(in srgb, var(--primary) 8%, white); border-radius: 999px; padding: 3px; }
    .tp-devices button { border: 0; background: none; border-radius: 999px; padding: 6px 14px; font-size: .85rem; font-weight: 600; color: #2f3b34; }
    .tp-devices button.active { background: var(--primary); color: #fff; }
    .tp-stage { background: color-mix(in srgb, var(--primary) 5%, #f3f5f4); border-radius: 16px; padding: 18px; display: flex; justify-content: center; }
    .tp-frame { width: 100%; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 14px 40px rgba(15, 40, 25, .14); transition: width .25s; }
    .tp-frame.mobile { width: 406px; max-width: 100%; border-radius: 28px; border: 8px solid #1c2620; }
    .tp-frame.mobile .tp-bar { display: none; }
    .tp-bar { display: flex; align-items: center; gap: 6px; padding: 9px 12px; background: #eef1ef; }
    .tp-bar span { width: 10px; height: 10px; border-radius: 50%; background: #d3d9d6; }
    .tp-bar em { margin-left: 10px; font-style: normal; font-size: .75rem; color: #4b5a51; background: #fff; border-radius: 999px; padding: 2px 12px; }
    .tp-viewport { position: relative; overflow: hidden; height: 620px; }
    .tp-viewport iframe { position: absolute; top: 0; left: 0; border: 0; transform-origin: 0 0; background: #fff; }
    .tp-loading { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: #fff; color: #4b5a51; font-size: .9rem; }
    .tp-loading.done { display: none; }
    .color-preset.active { box-shadow: 0 0 0 2px #fff, 0 0 0 4px var(--primary); }
    .theme-reset-btn { border: 1.5px solid var(--line); background: #fff; color: #1c2620; }
    .theme-reset-btn:hover { border-color: var(--primary); color: var(--primary); }
</style>

<script>
(function () {
    var saved  = @json($currentColor);
    var picker = document.getElementById('themePicker'), hex = document.getElementById('themeHex'),
        swatch = document.getElementById('themeSwatch'), changed = document.getElementById('themeChanged'),
        undo   = document.getElementById('themeUndo');
    var valid  = function (c) { return /^#[0-9a-f]{6}$/i.test(c); };
    var withHash = function (v) { v = (v || '').trim(); return v && v[0] !== '#' ? '#' + v : v; };

    // Storefront colour variables for a theme colour (same maths as Support/ThemeColor.php and the store layout).
    function storeVars(color) {
        var n = parseInt(color.slice(1), 16), r = n >> 16, g = (n >> 8) & 255, b = n & 255;
        var h = function (x) { return ('0' + Math.round(x).toString(16)).slice(-2); };
        var mix = function (p) { return '#' + h(r + (255 - r) * p) + h(g + (255 - g) * p) + h(b + (255 - b) * p); };
        var contrast = function (x, y) {
            var l = [x, y].map(function (c) {
                var v = c.map(function (n) { n /= 255; return n <= .03928 ? n / 12.92 : Math.pow((n + .055) / 1.055, 2.4); });
                return .2126 * v[0] + .7152 * v[1] + .0722 * v[2] + .05;
            });
            return Math.max(l[0], l[1]) / Math.min(l[0], l[1]);
        };
        var white = [255, 255, 255], dark;
        for (var f = .42; f > .05; f -= .04) {
            dark = [r, g, b].map(function (c) { return Math.round(c * f); });
            if (contrast(dark, white) >= 9) break;
        }
        return { '--dark': '#' + dark.map(h).join(''), '--primary-text': contrast([r, g, b], white) >= 2.5 ? '#ffffff' : '#1f2937',
                 '--primary': color, '--primary-dark': '#' + h(Math.max(0, r - 30)) + h(Math.max(0, g - 20)) + h(Math.max(0, b - 10)),
                 '--primary-light': mix(.88), '--primary-border': mix(.6) };
    }

    // Apply the brand colour to the dashboard and the preview right away (until saved).
    function apply(color, from) {
        if (!valid(color)) return;
        color = color.toLowerCase();
        document.documentElement.style.setProperty('--primary', color);
        swatch.style.background = color;
        if (from !== 'picker') picker.value = color;
        if (from !== 'hex') hex.value = color;
        paintPreview();
        document.querySelectorAll('.color-preset').forEach(function (b) { b.classList.toggle('active', b.dataset.color.toLowerCase() === color); });
        var dirty = color !== saved;
        changed.classList.toggle('d-none', !dirty);
        undo.classList.toggle('d-none', !dirty);
    }

    // ── Home page preview (same-site iframe, scaled to fit) ──
    var iframe = document.getElementById('tpIframe'), viewport = document.getElementById('tpViewport'),
        frame = document.getElementById('tpFrame'), device = 'desktop';
    var SIZES = { desktop: 1366, mobile: 390 };

    function paintPreview() {
        try {
            var doc = iframe.contentDocument;
            if (!doc || !doc.documentElement) return;
            var root = doc.documentElement.style, primary = withHash(hex.value);
            if (valid(primary)) { var v = storeVars(primary.toLowerCase()); Object.keys(v).forEach(function (k) { root.setProperty(k, v[k]); }); }
            var font = document.getElementById('font_family').value;
            var link = doc.getElementById('tpFont') || doc.head.appendChild(Object.assign(doc.createElement('link'), { id: 'tpFont', rel: 'stylesheet' }));
            link.href = 'https://fonts.googleapis.com/css2?family=' + font.replace(/ /g, '+') + ':wght@400;500;600;700;800&display=swap';
            root.setProperty('--font', "'" + font + "', 'Helvetica Neue', Helvetica, Arial, sans-serif");
            if (doc.body) doc.body.style.fontFamily = "'" + font + "', 'Inter', system-ui, sans-serif";
        } catch (e) { /* cross-origin: preview cannot be recoloured */ }
    }
    function fit() {
        var w = SIZES[device], avail = viewport.clientWidth || w, scale = Math.min(1, avail / w);
        iframe.style.width = w + 'px';
        iframe.style.height = (viewport.clientHeight / scale) + 'px';
        iframe.style.transform = 'scale(' + scale + ')';
    }
    iframe.addEventListener('load', function () {
        document.getElementById('tpLoading').classList.add('done');
        paintPreview();
        // The preview scrolls, but links, buttons and forms inside it must not navigate away.
        try {
            var d = iframe.contentDocument;
            d.addEventListener('click', function (e) { if (e.target.closest('a, button, [onclick], input[type=submit]')) { e.preventDefault(); e.stopPropagation(); } }, true);
            d.addEventListener('submit', function (e) { e.preventDefault(); }, true);
            d.documentElement.style.scrollBehavior = 'smooth';
        } catch (e) {}
    });
    document.querySelectorAll('.tp-devices button').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('.tp-devices button').forEach(function (x) { x.classList.toggle('active', x === b); });
            device = b.dataset.device;
            frame.classList.toggle('mobile', device === 'mobile');
            viewport.style.height = device === 'mobile' ? '720px' : '620px';
            fit();
            setTimeout(fit, 260);
        });
    });
    window.addEventListener('resize', fit);
    fit();

    picker.addEventListener('input', function () { apply(picker.value, 'picker'); });
    hex.addEventListener('input', function () { apply(withHash(hex.value), 'hex'); });
    document.querySelectorAll('.color-preset').forEach(function (b) { b.addEventListener('click', function () { apply(b.dataset.color); }); });
    undo.addEventListener('click', function () { apply(saved); });

    document.getElementById('font_family').addEventListener('change', paintPreview);

    // Another theme: load the store in that design (nothing is saved).
    document.querySelectorAll('input[name="theme"]').forEach(function (r) {
        r.addEventListener('change', function () {
            document.getElementById('tpLoading').classList.remove('done');
            iframe.src = @json(route('shop.front.home')) + '?preview_theme=' + encodeURIComponent(r.value);
        });
    });

    // Warn before leaving with unsaved changes.
    var form = hex.form, start = new URLSearchParams(new FormData(form)).toString(), submitting = false;
    form.addEventListener('submit', function () { submitting = true; });
    window.addEventListener('beforeunload', function (e) {
        if (!submitting && new URLSearchParams(new FormData(form)).toString() !== start) { e.preventDefault(); e.returnValue = ''; }
    });

    apply(saved);
})();
</script>
