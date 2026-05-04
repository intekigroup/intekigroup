@extends('layouts.app')

@section('title', 'Recurring expenses')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Recurring expenses</h1>
            <p class="text-sm text-slate-500">{{ $items->total() }} schedules · auto-generates expenses on the cycle you choose</p>
        </div>
        @can('expense.recurring')
            <a href="{{ route('recurring-expenses.create') }}" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                New recurring
            </a>
        @endcan
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Brand</label>
            <select name="brand_id" class="select">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brandId'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">All</option>
                <option value="active"   @selected($filters['status'] === 'active')>Active</option>
                <option value="due"      @selected($filters['status'] === 'due')>Due now</option>
                <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('recurring-expenses.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Brand</th>
                    <th>Category</th>
                    <th class="text-right">Amount</th>
                    <th>Frequency</th>
                    <th>Next run</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $r)
                    @php
                        $due = $r->is_active && $r->next_run_at && $r->next_run_at->lte(now()->startOfDay());
                    @endphp
                    <tr>
                        <td>
                            <div class="font-medium text-slate-800">{{ $r->name }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $r->auto_create ? 'auto' : 'manual' }}{{ $r->auto_mark_paid ? ' · auto-paid' : '' }}
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $r->brand?->color ?? '#94a3b8' }}"></span>
                                {{ $r->brand?->name ?? '—' }}
                            </span>
                        </td>
                        <td class="text-slate-700">{{ $r->category?->name ?? '—' }}</td>
                        <td class="text-right font-mono">TZS {{ number_format((float) $r->amount) }}</td>
                        <td>{{ \App\Models\RecurringExpense::FREQUENCIES[$r->frequency] ?? $r->frequency }}</td>
                        <td>
                            <span class="{{ $due ? 'text-amber-700 font-medium' : 'text-slate-700' }}">
                                {{ $r->next_run_at?->format('Y-m-d') ?? '—' }}
                            </span>
                        </td>
                        <td>
                            @if (! $r->is_active)
                                <span class="badge bg-slate-100 text-slate-600">Inactive</span>
                            @elseif ($due)
                                <span class="badge bg-amber-50 text-amber-700">Due</span>
                            @else
                                <span class="badge bg-emerald-50 text-emerald-700">Scheduled</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @can('expense.recurring')
                                <form method="POST" action="{{ route('recurring-expenses.runNow', $r) }}" class="inline" onsubmit="return confirm('Generate an expense from this schedule now?');">
                                    @csrf
                                    <button type="submit" class="text-sm text-inteki-700 hover:underline" {{ $r->is_active ? '' : 'disabled' }}>Run now</button>
                                </form>
                                <span class="text-slate-300 mx-1">·</span>
                                <a href="{{ route('recurring-expenses.edit', $r) }}" class="text-sm text-inteki-700 hover:underline">Edit</a>
                                <span class="text-slate-300 mx-1">·</span>
                                <form method="POST" action="{{ route('recurring-expenses.destroy', $r) }}" class="inline" onsubmit="return confirm('Remove this recurring schedule?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:underline">Delete</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No recurring expenses yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($items as $r)
            @php $due = $r->is_active && $r->next_run_at && $r->next_run_at->lte(now()->startOfDay()); @endphp
            <div class="card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $r->name }}</div>
                    @if (! $r->is_active)
                        <span class="badge bg-slate-100 text-slate-600">Inactive</span>
                    @elseif ($due)
                        <span class="badge bg-amber-50 text-amber-700">Due</span>
                    @else
                        <span class="badge bg-emerald-50 text-emerald-700">Scheduled</span>
                    @endif
                </div>
                <div class="text-sm text-slate-700">TZS {{ number_format((float) $r->amount) }} · {{ \App\Models\RecurringExpense::FREQUENCIES[$r->frequency] ?? $r->frequency }}</div>
                <div class="text-xs text-slate-500">{{ $r->brand?->name }} · next {{ $r->next_run_at?->format('Y-m-d') ?? '—' }}</div>
                @can('expense.recurring')
                    <div class="mt-2 flex items-center gap-3 text-sm">
                        <form method="POST" action="{{ route('recurring-expenses.runNow', $r) }}" onsubmit="return confirm('Generate now?');">
                            @csrf <button class="text-inteki-700 hover:underline" {{ $r->is_active ? '' : 'disabled' }}>Run now</button>
                        </form>
                        <a href="{{ route('recurring-expenses.edit', $r) }}" class="text-inteki-700 hover:underline">Edit</a>
                        <form method="POST" action="{{ route('recurring-expenses.destroy', $r) }}" onsubmit="return confirm('Remove?');">
                            @csrf @method('DELETE') <button class="text-red-600 hover:underline">Delete</button>
                        </form>
                    </div>
                @endcan
            </div>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No recurring expenses yet.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $items->links() }}</div>
@endsection
