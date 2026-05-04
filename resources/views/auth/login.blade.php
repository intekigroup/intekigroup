<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1a3fe6">
    <title>Sign in · {{ config('app.name') }}</title>

    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-inteki-50 via-white to-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="flex items-center gap-2 justify-center mb-6">
            <span class="w-10 h-10 rounded-xl bg-inteki-600 text-white grid place-items-center font-bold text-lg">i</span>
            <div class="text-center">
                <div class="font-semibold text-slate-900">{{ config('app.name') }}</div>
                <div class="text-xs text-slate-500">One platform · all Inteki brands</div>
            </div>
        </div>

        <div class="card card-pad">
            <h1 class="text-lg font-semibold text-slate-900 mb-1">Welcome back</h1>
            <p class="text-sm text-slate-500 mb-5">Sign in with your Inteki account.</p>

            @if ($errors->any())
                <div class="mb-4 px-3 py-2 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="identifier" class="block text-sm font-medium text-slate-700 mb-1.5">Email or phone</label>
                    <input id="identifier" name="identifier" type="text" required autofocus
                           value="{{ old('identifier') }}" class="input"
                           placeholder="you@inteki.test or +255 700 000 000">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs text-inteki-700 hover:underline">Forgot password?</a>
                    </div>
                    <input id="password" name="password" type="password" required class="input" placeholder="••••••••">
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded">
                    Remember me on this device
                </label>

                <button type="submit" class="btn-primary w-full">Sign in</button>
            </form>

            @if (app()->environment('local'))
                <div class="mt-5 border-t border-surface-border pt-4">
                    <div class="text-xs text-slate-500 mb-2">Demo accounts (password: <code class="text-slate-700">password</code>)</div>
                    <ul class="text-xs text-slate-600 space-y-0.5">
                        <li><code>admin@inteki.test</code> · Super Admin</li>
                        <li><code>ceo@inteki.test</code> · CEO</li>
                        <li><code>accountant@inteki.test</code> · Accountant</li>
                        <li><code>sales@inteki.test</code> · Sales Officer</li>
                        <li><code>designer@inteki.test</code> · Designer</li>
                        <li><code>hr@inteki.test</code> · HR Manager</li>
                    </ul>
                </div>
            @endif
        </div>

        <div class="mt-6 text-center text-xs text-slate-500">
            © {{ date('Y') }} Inteki Digital Solutions · v1.0
        </div>
    </div>
</body>
</html>
