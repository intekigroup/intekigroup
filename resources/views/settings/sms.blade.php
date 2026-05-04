@extends('layouts.app')

@section('title', 'NextSMS · settings')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.index') }}" class="ico-btn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl">NextSMS</h1>
            <p class="text-sm text-slate-500">Outbound SMS via NextSMS (Tanzania). Bulk + scheduled + delivery reports supported.</p>
        </div>
        @if ($isConfigured)
            <span class="badge bg-emerald-50 text-emerald-700">Configured</span>
            @if ($balance !== null)
                <span class="badge bg-slate-100 text-slate-700">Balance · {{ number_format($balance) }}</span>
            @endif
        @else
            <span class="badge bg-amber-50 text-amber-700">Not configured</span>
        @endif
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.sms.update') }}" class="space-y-5">
        @csrf @method('PUT')
        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Credentials</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Username</label>
                    <input type="text" name="username" value="" class="input font-mono" placeholder="{{ $cfg['username'] ? $cfg['username'] : 'Your NextSMS API username' }}">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Password</label>
                    <input type="password" name="password" value="" class="input font-mono" placeholder="{{ $cfg['password'] ? '•••••• (leave blank to keep)' : 'API password' }}">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Sender ID *</label>
                    <input type="text" name="sender_id" value="{{ old('sender_id', $cfg['sender_id'] ?: 'INTEKI') }}" class="input font-mono" maxlength="11">
                    <p class="text-xs text-slate-500 mt-1">Pre-registered with NextSMS. 11 chars max alphanumeric.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">API base URL</label>
                    <input type="text" name="api_base" value="{{ old('api_base', $cfg['api_base'] ?: 'https://messaging-service.co.tz') }}" class="input font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Delivery callback URL <span class="text-slate-400">(optional)</span></label>
                    <input type="text" name="callback_url" value="{{ old('callback_url', $cfg['callback_url']) }}" class="input font-mono" placeholder="{{ url('/webhooks/nextsms/delivery') }}">
                    <p class="text-xs text-slate-500 mt-1">Configure this URL in your NextSMS dashboard so delivery reports update message statuses automatically.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Webhook bearer token <span class="text-red-600">(required in production)</span></label>
                    <input type="password" name="webhook_token" value="" class="input font-mono" placeholder="{{ ($cfg['webhook_token'] ?? '') ? '•••••• (leave blank to keep)' : 'Random 32+ char secret' }}">
                    <p class="text-xs text-slate-500 mt-1">Register the same value in NextSMS as <code>Authorization: Bearer &lt;token&gt;</code>. Without this (and outside production) the webhook accepts all callers.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Allowed IPs <span class="text-slate-400">(optional)</span></label>
                    <input type="text" name="webhook_ips" value="{{ old('webhook_ips', $cfg['webhook_ips'] ?? '') }}" class="input font-mono" placeholder="41.222.x.x, 196.43.x.x">
                    <p class="text-xs text-slate-500 mt-1">Comma-separated. Used only when no bearer token is configured.</p>
                </div>
                <div class="flex items-center pt-6 sm:col-span-2">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="enabled" value="0">
                        <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $cfg['enabled']))>
                        <span class="text-sm text-slate-700">Enable real outbound delivery</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('settings.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Save</button>
        </div>
    </form>

    <div class="card card-pad mt-5 space-y-3">
        <h2 class="text-base font-semibold">Test send</h2>
        <form method="POST" action="{{ route('settings.sms.test') }}" class="space-y-3">
            @csrf
            <div class="flex items-center gap-3 text-sm">
                <label class="flex items-center gap-2"><input type="radio" name="mode" value="single" checked data-mode> <span>Single</span></label>
                <label class="flex items-center gap-2"><input type="radio" name="mode" value="bulk"   data-mode> <span>Bulk</span></label>
                <label class="flex items-center gap-2"><input type="radio" name="mode" value="scheduled" data-mode> <span>Scheduled</span></label>
            </div>

            <div data-show-when="single" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-4">
                    <label class="text-xs text-slate-500">Recipient</label>
                    <input type="text" name="recipient" class="input" placeholder="+255 7XX XXX XXX">
                </div>
                <div class="sm:col-span-8">
                    <label class="text-xs text-slate-500">Body</label>
                    <input type="text" name="body" class="input" placeholder="Hello from Inteki Central OS">
                </div>
            </div>

            <div data-show-when="bulk" class="grid grid-cols-1 gap-3" style="display:none;">
                <div>
                    <label class="text-xs text-slate-500">Recipients (comma or newline-separated)</label>
                    <textarea name="recipients" rows="3" class="input textarea font-mono"></textarea>
                </div>
                <div>
                    <label class="text-xs text-slate-500">Body</label>
                    <input type="text" name="body" class="input">
                </div>
            </div>

            <div data-show-when="scheduled" class="grid grid-cols-1 sm:grid-cols-12 gap-3" style="display:none;">
                <div class="sm:col-span-4">
                    <label class="text-xs text-slate-500">Recipient</label>
                    <input type="text" name="recipient" class="input">
                </div>
                <div class="sm:col-span-3">
                    <label class="text-xs text-slate-500">Date</label>
                    <input type="date" name="date" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-xs text-slate-500">Time</label>
                    <input type="time" name="time" class="input">
                </div>
                <div class="sm:col-span-3 flex items-end">
                    <input type="text" name="body" class="input" placeholder="Body" required>
                </div>
            </div>

            <button type="submit" class="btn-primary" {{ ! $isConfigured ? 'disabled' : '' }}>Send test</button>
        </form>
    </div>

    <script>
        document.addEventListener('change', (e) => {
            if (e.target.matches('[data-mode]')) {
                const mode = e.target.value;
                document.querySelectorAll('[data-show-when]').forEach((el) => {
                    el.style.display = el.dataset.showWhen === mode ? '' : 'none';
                });
            }
        });
    </script>
@endsection
