<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1a3fe6">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background:linear-gradient(135deg,#eff6ff 0%,#fff 50%,#f1f5f9 100%); margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px; color:#0f172a; }
        .card { max-width: 480px; width:100%; background:#fff; border-radius:14px; padding:32px; box-shadow:0 4px 12px rgba(15,23,42,0.06); text-align:center; }
        .code { display:inline-block; padding:6px 12px; background:#1a3fe6; color:#fff; border-radius:999px; font-weight:700; font-size:12px; letter-spacing:0.08em; }
        h1 { font-size:22px; margin:14px 0 6px; }
        p { color:#475569; margin:0 0 20px; line-height:1.55; font-size:14px; }
        .btn { display:inline-block; padding:10px 18px; background:#1a3fe6; color:#fff; text-decoration:none; border-radius:8px; font-size:14px; font-weight:500; }
        .btn:hover { background:#1530b8; }
        .brand { color:#94a3b8; font-size:12px; margin-top:24px; }
    </style>
</head>
<body>
    <div class="card">
        <span class="code">@yield('code')</span>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}" class="btn">Back to {{ config('app.name') }}</a>
        <div class="brand">© {{ date('Y') }} Inteki Digital Solutions</div>
    </div>
</body>
</html>
