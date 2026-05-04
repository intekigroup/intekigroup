@extends('layouts.app')

@section('title', 'Monthly digest · settings')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.index') }}" class="ico-btn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl">Monthly KPI digest</h1>
            <p class="text-sm text-slate-500">Auto-emailed on the 1st of each month at 06:00 to the recipients below. Includes prior-month P&L, top clients, top expense categories, and overdue AR.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.digest.update') }}" class="space-y-5">
        @csrf @method('PUT')
        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Recipients</h2>
            <textarea name="recipients" rows="3" class="input textarea font-mono" placeholder="ceo@example.com, gm@example.com, accountant@example.com">{{ old('recipients', $recipients) }}</textarea>
            <p class="text-xs text-slate-500">Comma-separated email addresses. Leave blank to disable the monthly send.</p>
            @if ($last_run)
                <p class="text-xs text-slate-500">Last run: {{ $last_run }}</p>
            @endif
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('settings.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Save</button>
        </div>
    </form>

    <form method="POST" action="{{ route('settings.digest.run') }}" class="card card-pad mt-5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end" onsubmit="return confirm('Run the digest now?');">
        @csrf
        <div class="sm:col-span-12">
            <h2 class="text-base font-semibold">Run now</h2>
            <p class="text-xs text-slate-500">Useful for testing. Defaults to last month.</p>
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Month (YYYY-MM, optional)</label>
            <input type="text" name="month" class="input font-mono" placeholder="2026-04">
        </div>
        <div class="sm:col-span-3 flex items-center gap-2 pt-6">
            <label class="flex items-center gap-2"><input type="checkbox" name="dry" value="1"> <span class="text-sm">Dry run</span></label>
        </div>
        <div class="sm:col-span-6 flex items-end justify-end">
            <button type="submit" class="btn-secondary">Trigger reports:send-monthly-digest</button>
        </div>
    </form>
@endsection
