@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="mb-5">
        <h1 class="text-xl sm:text-2xl">Settings</h1>
        <p class="text-sm text-slate-500">Configure brands, app preferences, and review roles & permissions.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
        <a href="{{ route('settings.brands.index') }}" class="card card-pad hover:bg-slate-50 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs uppercase tracking-wider text-slate-500">Brands</div>
                    <h2 class="text-base font-semibold mt-1">Brand profiles</h2>
                    <p class="text-sm text-slate-600 mt-1">Bank accounts, mobile money, sender IDs, prefixes, default terms — drives invoice generation.</p>
                </div>
                <span class="text-2xl">🏷️</span>
            </div>
            <div class="mt-3 text-sm font-medium text-inteki-700">{{ $brands->count() }} brands · {{ $brands->where('is_active', true)->count() }} active</div>
        </a>

        <a href="{{ route('settings.app') }}" class="card card-pad hover:bg-slate-50 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs uppercase tracking-wider text-slate-500">App</div>
                    <h2 class="text-base font-semibold mt-1">App preferences</h2>
                    <p class="text-sm text-slate-600 mt-1">Default currency, fiscal year, tax rate, rounding, overdue threshold.</p>
                </div>
                <span class="text-2xl">⚙️</span>
            </div>
            <div class="mt-3 text-sm font-medium text-inteki-700">Edit defaults</div>
        </a>

        <a href="{{ route('settings.roles') }}" class="card card-pad hover:bg-slate-50 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs uppercase tracking-wider text-slate-500">Access</div>
                    <h2 class="text-base font-semibold mt-1">Roles & permissions</h2>
                    <p class="text-sm text-slate-600 mt-1">{{ $rolesCount }} roles · {{ $permsCount }} permissions defined.</p>
                </div>
                <span class="text-2xl">🛡️</span>
            </div>
            <div class="mt-3 text-sm font-medium text-inteki-700">Edit roles</div>
        </a>

        <a href="{{ route('settings.sms') }}" class="card card-pad hover:bg-slate-50 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs uppercase tracking-wider text-slate-500">Channels</div>
                    <h2 class="text-base font-semibold mt-1">NextSMS</h2>
                    <p class="text-sm text-slate-600 mt-1">Send SMS (single, bulk, scheduled) via NextSMS Tanzania with delivery reports.</p>
                </div>
                <span class="text-2xl">📱</span>
            </div>
            <div class="mt-3 text-sm font-medium text-inteki-700">Configure</div>
        </a>

        <a href="{{ route('settings.whatsapp') }}" class="card card-pad hover:bg-slate-50 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs uppercase tracking-wider text-slate-500">Channels</div>
                    <h2 class="text-base font-semibold mt-1">WhatsApp Cloud API</h2>
                    <p class="text-sm text-slate-600 mt-1">Connect Meta credentials to deliver WhatsApp messages from the Communications hub.</p>
                </div>
                <span class="text-2xl">💬</span>
            </div>
            <div class="mt-3 text-sm font-medium text-inteki-700">Configure</div>
        </a>

        <a href="{{ route('settings.digest') }}" class="card card-pad hover:bg-slate-50 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs uppercase tracking-wider text-slate-500">Automation</div>
                    <h2 class="text-base font-semibold mt-1">Monthly KPI digest</h2>
                    <p class="text-sm text-slate-600 mt-1">Email leadership a P&L + AR snapshot on the 1st of each month.</p>
                </div>
                <span class="text-2xl">📈</span>
            </div>
            <div class="mt-3 text-sm font-medium text-inteki-700">Configure</div>
        </a>

        <a href="{{ route('settings.invoiceReminders') }}" class="card card-pad hover:bg-slate-50 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs uppercase tracking-wider text-slate-500">Automation</div>
                    <h2 class="text-base font-semibold mt-1">Invoice reminders to clients</h2>
                    <p class="text-sm text-slate-600 mt-1">Daily WhatsApp/SMS reminders to clients for invoices that are overdue or due soon.</p>
                </div>
                <span class="text-2xl">📨</span>
            </div>
            <div class="mt-3 text-sm font-medium text-inteki-700">Configure</div>
        </a>

        <a href="{{ route('settings.loanReminders') }}" class="card card-pad hover:bg-slate-50 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs uppercase tracking-wider text-slate-500">Automation</div>
                    <h2 class="text-base font-semibold mt-1">Loan reminders</h2>
                    <p class="text-sm text-slate-600 mt-1">Daily SMS digest of upcoming + overdue loan installments to the bookkeeper.</p>
                </div>
                <span class="text-2xl">🔔</span>
            </div>
            <div class="mt-3 text-sm font-medium text-inteki-700">Configure</div>
        </a>

        <a href="{{ route('settings.users.index') }}" class="card card-pad hover:bg-slate-50 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs uppercase tracking-wider text-slate-500">Access</div>
                    <h2 class="text-base font-semibold mt-1">Users</h2>
                    <p class="text-sm text-slate-600 mt-1">{{ $usersCount }} accounts · assign roles, brands, login access.</p>
                </div>
                <span class="text-2xl">👥</span>
            </div>
            <div class="mt-3 text-sm font-medium text-inteki-700">Manage users</div>
        </a>
    </div>
@endsection
