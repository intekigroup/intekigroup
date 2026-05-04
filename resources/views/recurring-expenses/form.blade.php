@extends('layouts.app')

@section('title', $item->exists ? 'Edit recurring expense' : 'New recurring expense')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('recurring-expenses.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $item->exists ? 'Edit recurring expense' : 'New recurring expense' }}</h1>
            <p class="text-sm text-slate-500">{{ $item->exists ? $item->name : 'Schedule a recurring expense to auto-generate on cycle' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $item->exists ? route('recurring-expenses.update', $item) : route('recurring-expenses.store') }}"
          class="space-y-5">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Schedule</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Description *</label>
                    <input type="text" name="name" value="{{ old('name', $item->name) }}" class="input" required placeholder="e.g. Office rent, Internet, Hosting" autofocus>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand *</label>
                    <select name="brand_id" class="select" required>
                        <option value="">Select brand</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $item->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Category</label>
                    <select name="category_id" class="select">
                        <option value="">Uncategorised</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected(old('category_id', $item->category_id) == $c->id)>{{ $c->name }} <span class="text-xs">({{ $c->group }})</span></option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Amount (TZS) *</label>
                    <input type="number" step="0.01" min="0" name="amount" value="{{ old('amount', $item->amount) }}" class="input font-mono" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Frequency *</label>
                    <select name="frequency" class="select" required>
                        @foreach (\App\Models\RecurringExpense::FREQUENCIES as $key => $label)
                            <option value="{{ $key }}" @selected(old('frequency', $item->frequency) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Start date *</label>
                    <input type="date" name="start_date" value="{{ old('start_date', optional($item->start_date)->toDateString()) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">End date <span class="text-slate-400">(optional)</span></label>
                    <input type="date" name="end_date" value="{{ old('end_date', optional($item->end_date)->toDateString()) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Next run on</label>
                    <input type="date" name="next_run_at" value="{{ old('next_run_at', optional($item->next_run_at)->toDateString()) }}" class="input">
                    <p class="text-xs text-slate-500 mt-1">Defaults to start date. Updates automatically after each generation.</p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Reminder days before</label>
                    <input type="number" min="0" max="30" name="reminder_days_before" value="{{ old('reminder_days_before', $item->reminder_days_before ?? 3) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <h2 class="text-base font-semibold">Behaviour</h2>
            <label class="flex items-start gap-2">
                <input type="hidden" name="auto_create" value="0">
                <input type="checkbox" name="auto_create" value="1" @checked(old('auto_create', $item->auto_create ?? true))>
                <span class="text-sm text-slate-700">
                    Auto-create expense on the scheduled date
                    <span class="block text-xs text-slate-500">Disable to only show "due" reminders without creating expenses.</span>
                </span>
            </label>
            <label class="flex items-start gap-2">
                <input type="hidden" name="auto_mark_paid" value="0">
                <input type="checkbox" name="auto_mark_paid" value="1" @checked(old('auto_mark_paid', $item->auto_mark_paid ?? false))>
                <span class="text-sm text-slate-700">
                    Mark generated expense as <em>Paid</em>
                    <span class="block text-xs text-slate-500">Use for fixed standing orders that already debit your account.</span>
                </span>
            </label>
            <label class="flex items-start gap-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
                <span class="text-sm text-slate-700">Active</span>
            </label>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('recurring-expenses.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $item->exists ? 'Save changes' : 'Schedule' }}</button>
        </div>
    </form>
@endsection
