@extends('layouts.app')

@section('title', 'App preferences')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">App preferences</h1>
            <p class="text-sm text-slate-500">System-wide defaults applied to invoices, reports, and tax calculations.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.app.update') }}" class="space-y-5 max-w-3xl">
        @csrf @method('PUT')

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Read-only (.env-managed)</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">App name</dt><dd>{{ $appName }}</dd></div>
                <div><dt class="text-slate-500">Timezone</dt><dd>{{ $timezone }}</dd></div>
                <div><dt class="text-slate-500">Locale</dt><dd>{{ $locale }}</dd></div>
            </dl>
            <p class="text-xs text-slate-500">Edit these in <code>.env</code> and run <code>php artisan config:clear</code> to apply.</p>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Currency & finance</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Default currency *</label>
                    <input type="text" name="currency" value="{{ old('currency', $currency) }}" class="input" maxlength="8" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Fiscal year start (MM-DD) *</label>
                    <input type="text" name="fiscal_year_start" value="{{ old('fiscal_year_start', $fiscalStart) }}" class="input" placeholder="01-01" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Default tax rate (%) *</label>
                    <input type="number" min="0" max="100" step="0.01" name="default_tax_rate" value="{{ old('default_tax_rate', $taxRate) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Rounding mode *</label>
                    <select name="rounding_mode" class="select" required>
                        @foreach (['half_up' => 'Half up', 'half_down' => 'Half down', 'half_even' => 'Half even (banker)', 'floor' => 'Floor', 'ceil' => 'Ceiling'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('rounding_mode', $rounding) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Mark invoices overdue after (days) *</label>
                    <input type="number" min="0" max="365" name="overdue_after_days" value="{{ old('overdue_after_days', $overdueDays) }}" class="input" required>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2">
            <button type="submit" class="btn-primary">Save preferences</button>
        </div>
    </form>
@endsection
