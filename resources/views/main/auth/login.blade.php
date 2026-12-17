<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in - SajiloBhoj control panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Inter, system-ui, sans-serif; background: #f4f6fb; min-height: 100vh; display: grid; place-items: center; padding: 16px; }
        .card { border: 0; border-radius: 20px; box-shadow: 0 12px 32px rgba(15, 23, 42, .08); max-width: 400px; width: 100%; }
    </style>
</head>
<body>
<div class="card p-4">
    <h1 class="h4 fw-bold mb-1">SajiloBhoj control panel</h1>
    <p class="text-secondary mb-4">Sign in to manage every workspace.</p>
    <form method="POST" action="{{ route('main.login.attempt') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <input id="password" type="password" name="password" class="form-control" required>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label" for="remember">Remember me</label>
        </div>
        <button class="btn btn-primary w-100">Sign in</button>
    </form>
</div>
</body>
</html>
