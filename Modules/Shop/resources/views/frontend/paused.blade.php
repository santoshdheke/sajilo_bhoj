{{-- Storefront while the shop's SajiloBhoj subscription has run out of balance (Http\Middleware\EnsureShopOpen). --}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $name }} — back soon</title>
    @include('shop::partials.favicon', ['color' => $color])
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary: {{ preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : '#f97316' }}; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box;
               font-family: Inter, system-ui, sans-serif; color: #1c252e; text-align: center;
               background: linear-gradient(160deg, color-mix(in srgb, var(--primary) 10%, white), #f8faf9 60%); }
        .box { max-width: 460px; }
        .mark { width: 76px; height: 76px; margin: 0 auto 18px; border-radius: 22px; display: flex; align-items: center; justify-content: center; font-size: 2.2rem;
                color: var(--primary); background: color-mix(in srgb, var(--primary) 14%, white); }
        h1 { font-size: 1.9rem; font-weight: 800; margin: 0 0 10px; color: color-mix(in srgb, var(--primary) 60%, black); }
        p { color: #5b6660; line-height: 1.6; margin: 0; }
        .badge { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 14px; padding: 5px 12px; border-radius: 999px; font-size: .8rem; font-weight: 600;
                 color: color-mix(in srgb, var(--primary) 70%, black); background: color-mix(in srgb, var(--primary) 14%, white); }
    </style>
</head>
<body>
    <div class="box">
        <div class="mark"><i class="bi bi-shop"></i></div>
        <div class="badge"><i class="bi bi-clock"></i> Back soon</div>
        <h1>{{ $name }}</h1>
        <p>Our online store is taking a short break. We'll be back shortly — thank you for your patience!</p>
    </div>
</body>
</html>
