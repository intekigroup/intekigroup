@extends('layouts.app')

@section('title', 'Loan reminders · settings')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.index') }}" class="ico-btn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl">Loan reminders</h1>
            <p class="text-sm text-slate-500">Daily 06:15 cron flips past-due loan installments to overdue and SMS-pings the bookkeeper with the upcoming-installments digest.</p>
        </div>
        @if ($cfg['enabled'])
            <span class="badge bg-emerald-50 text-emerald-700">Enabled</span>
        @else
            <span class="badge bg-slate-100 text-slate-600">Disabled</span>
        @endif
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.loanReminders.update') }}" class="space-y-5">
        @csrf @method('PUT')

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Reminder window</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Lookahead (days)</label>
                    <input type="number" min="0" max="30" name="days" value="{{ old('days', $cfg['days']) }}" class="input font-mono">
                    <p class="text-xs text-slate-500 mt-1">Installments due in the next N days are included in the digest. Overdue installments are always included.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Bookkeeper SMS recipient</label>
                    <input type="text" name="to" value="{{ old('to', $cfg['to']) }}" class="input" placeholder="+255 7XX XXX XXX">
                    <p class="text-xs text-slate-500 mt-1">Sent via NextSMS. Configure NextSMS first or messages will only land in the log.</p>
                </div>
                <div class="flex items-center pt-2 sm:col-span-2">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="enabled" value="0">
                        <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $cfg['enabled']))>
                        <span class="text-sm text-slate-700">Enable daily reminder send</span>
                    </label>
                </div>
            </div>
            @if ($cfg['last_run'])
                <p class="text-xs text-slate-500">Last sent: {{ $cfg['last_run'] }}</p>
            @endif
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('settings.index') }}" class="btn-ghost">Cancel</a>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary">Save</button>
            </div>
        </div>
    </form>

    <form method="POST" action="{{ route('settings.loanReminders.run') }}" class="card card-pad mt-5" onsubmit="return confirm('Run the reminder cron now? Sends SMS immediately if a recipient is set and NextSMS is configured.');">
        @csrf
        <h2 class="text-base font-semibold mb-2">Run now</h2>
        <p class="text-xs text-slate-500 mb-3">Useful for testing. Resets the daily idempotency marker.</p>
        <button type="submit" class="btn-secondary">Trigger loans:run-reminders</button>
    </form>
@endsection
