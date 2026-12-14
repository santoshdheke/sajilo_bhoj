{{-- Shopping cart with parcels and a bag in the theme colour (home hero without a banner image). --}}
<svg viewBox="0 0 520 380" aria-hidden="true">
    <defs>
        <linearGradient id="t3Box" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#e0ab70"/><stop offset="1" stop-color="#c78a4b"/></linearGradient>
        <linearGradient id="t3Steel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#b6bec7"/><stop offset="1" stop-color="#7c8792"/></linearGradient>
    </defs>
    <ellipse cx="270" cy="362" rx="215" ry="11" fill="#0f172a" opacity=".08"/>
    <g stroke="var(--primary)" stroke-width="8" stroke-linecap="round"><path d="M96 92l-18-10"/><path d="M112 66l-12-26"/><path d="M86 120l-20 2"/></g>
    {{-- parcels in the cart --}}
    <rect x="160" y="108" width="92" height="70" rx="3" fill="url(#t3Box)"/><path d="M198 108h16v26h-16z" fill="#f3d9b5"/>
    <rect x="146" y="176" width="112" height="90" rx="3" fill="url(#t3Box)"/><path d="M192 176h18v30h-18z" fill="#f3d9b5"/><rect x="156" y="244" width="30" height="12" rx="2" fill="#a86f35"/>
    {{-- bags --}}
    <path d="M256 96h70l8 168h-78z" fill="var(--primary)"/><path d="M256 96h70l8 168h-78z" fill="#000" opacity=".28"/>
    <path d="M272 100V72a20 20 0 0140 0v28" fill="none" stroke="var(--primary)" stroke-width="5"/>
    <path d="M292 94h124l-8 172H300z" fill="var(--primary)"/><path d="M388 94h28l-8 172h-18z" fill="#000" opacity=".14"/>
    <path d="M324 102V62a28 28 0 0156 0v40" fill="none" stroke="var(--dark)" stroke-width="5" stroke-linecap="round"/>
    <g transform="translate(325 142)"><path d="M14 14v-4a12 12 0 0124 0v4" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round"/><path d="M4 12h44l4 42H0z" fill="#fff"/><path d="M16 28c3 10 17 10 20 0" fill="none" stroke="var(--primary)" stroke-width="5" stroke-linecap="round"/></g>
    {{-- basket --}}
    <g fill="none" stroke="url(#t3Steel)" stroke-linecap="round">
        <path d="M112 160h326" stroke-width="7"/><path d="M112 160l32 120h262l32-120" stroke-width="6" stroke-linejoin="round"/>
        <g stroke-width="2.6"><path d="M120 190h310M128 220h294M136 250h278"/><path d="M152 160l22 120M192 160l14 120M232 160l8 120M272 160l2 120M312 160l-4 120M352 160l-10 120M392 160l-18 120"/></g>
        <path d="M438 160l28-92" stroke-width="7"/><path d="M406 280c20 6 16 46-8 46H166" stroke-width="7"/><path d="M150 280l22 46" stroke-width="6"/>
    </g>
    <path d="M396 68h92" stroke="var(--dark)" stroke-width="15" stroke-linecap="round"/><path d="M112 160h34" stroke="var(--primary)" stroke-width="10" stroke-linecap="round"/>
    @foreach ([190, 390] as $x)<circle cx="{{ $x }}" cy="345" r="18" fill="#1f2937"/><circle cx="{{ $x }}" cy="345" r="7" fill="#cbd5e1"/>@endforeach
    {{-- parcels on the floor --}}
    <g transform="rotate(8 70 310)"><rect x="34" y="268" width="76" height="84" rx="3" fill="url(#t3Box)"/><path d="M64 268h15v28H64z" fill="#f3d9b5"/></g>
    <rect x="92" y="300" width="78" height="60" rx="3" fill="#d39a5c"/><path d="M124 300h14v22h-14z" fill="#f3d9b5"/>
</svg>
