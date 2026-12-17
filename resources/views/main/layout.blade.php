<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Control panel') - SajiloBhoj</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: Inter, system-ui, sans-serif; background: #f4f6fb; color: #1f2937; }
        .sidebar { width: 240px; min-height: 100vh; background: #111827; position: fixed; inset: 0 auto 0 0; padding: 20px 14px; }
        .sidebar .brand { color: #fff; font-weight: 800; font-size: 1.15rem; padding: 4px 10px 20px; display: flex; gap: 8px; align-items: center; }
        .sidebar .nav-link { color: #9ca3af; border-radius: 10px; padding: 9px 12px; display: flex; gap: 10px; align-items: center; font-weight: 500; }
        .sidebar .nav-link:hover { color: #fff; background: rgba(255, 255, 255, .06); }
        .sidebar .nav-link.active { color: #fff; background: #4f46e5; }
        .main { margin-left: 240px; padding: 28px 32px; }
        .card { border: 0; border-radius: 16px; box-shadow: 0 8px 24px rgba(15, 23, 42, .05); }
        .stat .num { font-size: 1.8rem; font-weight: 800; }
        .type-badge { text-transform: capitalize; }
        @media (max-width: 768px) { .sidebar { position: static; width: auto; min-height: 0; } .main { margin-left: 0; padding: 20px 16px; } }
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="brand"><i class="bi bi-grid-1x2-fill text-primary"></i> SajiloBhoj</div>
    <nav class="nav flex-column gap-1">
        <a class="nav-link {{ request()->routeIs('main.dashboard') ? 'active' : '' }}" href="{{ route('main.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="nav-link {{ request()->routeIs('main.companies.*') ? 'active' : '' }}" href="{{ route('main.companies.index') }}"><i class="bi bi-buildings"></i> Workspaces</a>
    </nav>
    <form method="POST" action="{{ route('main.logout') }}" class="mt-4 px-2">
        @csrf
        <div class="text-secondary small mb-2 text-truncate">{{ auth('main')->user()->name }}</div>
        <button class="btn btn-sm btn-outline-light w-100"><i class="bi bi-box-arrow-right"></i> Sign out</button>
    </form>
</aside>
<main class="main">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
