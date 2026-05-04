@extends('layouts.app')

@section('title', 'WhatsApp Cloud API · settings')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.index') }}" class="ico-btn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl">WhatsApp Cloud API</h1>
            <p class="text-sm text-slate-500">Outbound WhatsApp uses Meta's Graph API. Without these credentials, messages are logged and marked sent without leaving the system.</p>
        </div>
        @if ($isConfigured)
            <span class="badge bg-emerald-50 text-emerald-700">Configured</span>
        @else
            <span class="badge bg-amber-50 text-amber-700">Not configured</span>
        @endif
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.whatsapp.update') }}" class="space-y-5">
        @csrf @method('PUT')
        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Credentials</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Permanent access token</label>
                    <input type="password" name="token" value="" class="input font-mono" placeholder="{{ $cfg['token'] ? '•••••• (leave blank to keep)' : 'Paste token from Meta App dashboard' }}">
                    <p class="text-xs text-slate-500 mt-1">Stored in DB settings table; never logged. Leave blank to retain the existing token.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Phone number ID</label>
                    <input type="text" name="phone_number_id" value="{{ old('phone_number_id', $cfg['phone_number_id']) }}" class="input font-mono">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Inbound brand</label>
                    <select name="brand_id" class="input">
                        <option value="">— first active brand —</option>
                        @foreach ($allBrands as $b)
                            <option value="{{ $b->id }}" @selected((int) old('brand_id', $inboundBrandId) === $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 mt-1">Inbound webhooks land under this brand. Leave blank to use the first active brand.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">API version</label>
                    <input type="text" name="api_version" value="{{ old('api_version', $cfg['api_version'] ?: 'v20.0') }}" class="input font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">API base URL <span class="text-slate-400">(advanced — change only if proxying)</span></label>
                    <input type="text" name="api_base" value="{{ old('api_base', $cfg['api_base'] ?: 'https://graph.facebook.com') }}" class="input font-mono">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Webhook verify token</label>
                    <input type="text" name="verify_token" value="{{ old('verify_token', $cfg['verify_token']) }}" class="input font-mono" placeholder="A random string you choose">
                    <p class="text-xs text-slate-500 mt-1">In Meta dashboard → Webhooks, set callback URL = <span class="font-mono">{{ url('/webhooks/whatsapp') }}</span> and verify token = the value above.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">App secret</label>
                    <input type="password" name="app_secret" value="" class="input font-mono" placeholder="{{ ! empty($cfg['app_secret']) ? '•••••• (leave blank to keep)' : 'Meta App dashboard → Settings → Basic → App Secret' }}">
                    <p class="text-xs text-slate-500 mt-1">Required in production: Meta signs every webhook with HMAC-SHA256 using this secret. Leave blank to retain the existing value.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Default template name</label>
                    <input type="text" name="default_template" value="{{ old('default_template', $cfg['default_template']) }}" class="input font-mono" placeholder="e.g. invoice_reminder_v1">
                    <p class="text-xs text-slate-500 mt-1">Free-form text only works inside a 24h customer-service window — outside, you must send via an approved template.</p>
                </div>
                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="enabled" value="0">
                        <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $cfg['enabled']))>
                        <span class="text-sm text-slate-700">Enable real outbound delivery</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <div>
                <h2 class="text-base font-semibold">Bot</h2>
                <p class="text-xs text-slate-500">Auto-reply engine for inbound WhatsApp messages. Sessions expire after 30 minutes of silence; bot stays silent if a teammate replied within 30 minutes.</p>
            </div>
            <label class="flex items-center gap-2">
                <input type="hidden" name="bot_enabled" value="0">
                <input type="checkbox" name="bot_enabled" value="1" @checked(old('bot_enabled', $botEnabled))>
                <span class="text-sm text-slate-700">Enable WhatsApp bot for inbound messages</span>
            </label>
            <p class="text-xs text-slate-500">Manage bot conversations from the <a class="text-inteki-700 underline" href="{{ route('inbox.whatsapp') }}">WhatsApp Inbox</a>. Pause the bot per conversation from there.</p>
        </div>

        <div class="card card-pad space-y-4">
            <div>
                <h2 class="text-base font-semibold">Auto-templates</h2>
                <p class="text-xs text-slate-500">Proactive messages fired when business events happen. Each must match an approved Meta template name. Outside the 24h customer-service window, only templates can be sent.</p>
            </div>
            <table class="w-full text-sm">
                <thead class="text-xs uppercase text-slate-500 border-b border-surface-border">
                    <tr>
                        <th class="text-left py-2">Event</th>
                        <th class="text-left py-2 w-20">On</th>
                        <th class="text-left py-2">Template name (Meta)</th>
                        <th class="text-left py-2 w-20">Lang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-border">
                    @php
                        $labels = [
                            'invoice_ready'    => 'Invoice issued / sent',
                            'payment_received' => 'Payment received → receipt',
                            'job_ready'        => 'Printing job ready / completed',
                        ];
                    @endphp
                    @foreach ($templates as $key => $t)
                        <tr>
                            <td class="py-3">
                                <div class="font-medium text-slate-800">{{ $labels[$key] }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $key }}</div>
                            </td>
                            <td class="py-3">
                                <input type="hidden" name="templates[{{ $key }}][enabled]" value="0">
                                <input type="checkbox" name="templates[{{ $key }}][enabled]" value="1" @checked($t['enabled'])>
                            </td>
                            <td class="py-3">
                                <input type="text" name="templates[{{ $key }}][name]" value="{{ $t['name'] }}" class="input font-mono" placeholder="e.g. invoice_ready_en_v1">
                            </td>
                            <td class="py-3">
                                <input type="text" name="templates[{{ $key }}][lang]" value="{{ $t['lang'] }}" class="input font-mono" maxlength="8">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('settings.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Save</button>
        </div>
    </form>

    <div class="card card-pad mt-5 space-y-3">
        <h2 class="text-base font-semibold">Test send</h2>
        <p class="text-xs text-slate-500">Sends a real message via Meta if configured. Use your own phone for verification.</p>
        <form method="POST" action="{{ route('settings.whatsapp.test') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            @csrf
            <div class="sm:col-span-4">
                <label class="text-xs text-slate-500">Recipient (E.164)</label>
                <input type="text" name="recipient" class="input" required placeholder="+255 7XX XXX XXX">
            </div>
            <div class="sm:col-span-6">
                <label class="text-xs text-slate-500">Body</label>
                <input type="text" name="body" class="input" required placeholder="Hello from Inteki Central OS">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="btn-primary w-full" {{ ! $isConfigured ? 'disabled' : '' }}>Send</button>
            </div>
        </form>
    </div>
@endsection
