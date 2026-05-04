@extends('layouts.app')

@section('title', 'Invoice reminders · settings')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.index') }}" class="ico-btn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl">Invoice reminders to clients</h1>
            <p class="text-sm text-slate-500">Daily 06:45 cron sends WhatsApp/SMS reminders to clients for invoices that are overdue or due in N days. Respects per-client opt-ins and the do-not-contact flag.</p>
        </div>
        @if ($cfg['enabled']) <span class="badge bg-emerald-50 text-emerald-700">Enabled</span>
        @else <span class="badge bg-slate-100 text-slate-600">Disabled</span> @endif
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.invoiceReminders.update') }}" class="space-y-5">
        @csrf @method('PUT')

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Behaviour</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Lookahead (days)</label>
                    <input type="number" min="0" max="30" name="days" value="{{ old('days', $cfg['days']) }}" class="input font-mono">
                    <p class="text-xs text-slate-500 mt-1">Invoices due in the next N days are included. Overdue invoices are always included.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Stop nagging after (days overdue)</label>
                    <input type="number" min="1" max="365" name="overdue_max_age" value="{{ old('overdue_max_age', $cfg['overdue_max_age']) }}" class="input font-mono">
                    <p class="text-xs text-slate-500 mt-1">Older invoices won't trigger reminders — escalate to manual collections instead.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Preferred channel</label>
                    <select name="channel_pref" class="select" required>
                        <option value="whatsapp" @selected(old('channel_pref', $cfg['channel_pref']) === 'whatsapp')>WhatsApp first, fall back to SMS</option>
                        <option value="sms"      @selected(old('channel_pref', $cfg['channel_pref']) === 'sms')>SMS first, fall back to WhatsApp</option>
                    </select>
                </div>
                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="enabled" value="0">
                        <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $cfg['enabled']))>
                        <span class="text-sm text-slate-700">Enable daily reminders</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('settings.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Save</button>
        </div>
    </form>

    <form method="POST" action="{{ route('settings.invoiceReminders.run') }}" class="card card-pad mt-5" onsubmit="return confirm('Run the invoice reminder cron now? Sends real WhatsApp/SMS to opt-in clients.');">
        @csrf
        <h2 class="text-base font-semibold mb-2">Run now</h2>
        <p class="text-xs text-slate-500 mb-3">Useful for testing. Per-invoice per-day dedupe still applies — no duplicate sends if a client was already reminded today.</p>
        <button type="submit" class="btn-secondary">Trigger invoices:remind-clients</button>
    </form>
@endsection
