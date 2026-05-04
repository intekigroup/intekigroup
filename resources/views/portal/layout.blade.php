<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Client portal') · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800" style="font-family: Inter, sans-serif;">
    <header class="bg-white border-b border-surface-border">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between">
            <a href="{{ url('/portal') }}" class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-inteki-600 text-white grid place-items-center font-bold">i</span>
                <span class="font-semibold">{{ config('app.name') }}</span>
            </a>
            @if (session('portal_client_id'))
                <form method="POST" action="{{ route('portal.logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-slate-600 hover:text-slate-900">Sign out</button>
                </form>
            @endif
        </div>
    </header>
    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-6">
        @if (session('success'))
            <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
    <footer class="max-w-4xl mx-auto px-4 sm:px-6 py-6 text-xs text-slate-500 text-center">
        © {{ date('Y') }} {{ config('app.name') }} · Client portal
    </footer>
</body>
</html>
