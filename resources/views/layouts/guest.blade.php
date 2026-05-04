<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1a3fe6">
    <title>@yield('title', 'Inteki Central OS') · {{ config('app.name') }}</title>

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

        @yield('content')
    </div>
</body>
</html>
