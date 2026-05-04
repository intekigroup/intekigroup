@extends('layouts.app')

@section('title', 'Expenses')

@php
    $statusBadge = [
        'draft'            => 'badge-draft',
        'pending_approval' => 'badge-pending',
        'approved'         => 'badge-approved',
        'partial'          => 'badge-partial',
        'paid'             => 'badge-paid',
        'rejected'         => 'badge bg-red-100 text-red-700',
        'cancelled'        => 'badge-rejected',
        'reversed'         => 'badge bg-stone-100 text-stone-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Expenses</h1>
            <p class="text-sm text-slate-500">{{ $expenses->total() }} total · spend & approvals</p>
        </div>
        <a href="{{ route('expenses.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            New expense
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Records</span><span class="kpi-value">{{ $totals['count'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Total spend</span><span class="kpi-value">TZS {{ number_format($totals['total']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Paid</span><span class="kpi-value">TZS {{ number_format($totals['paid']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Pending approval</span><span class="kpi-value text-amber-700">TZS {{ number_format($totals['pending']) }}</span></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Number or description…" class="input">
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Brand</label>
            <select name="brand_id" class="select">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brandId'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Type</label>
            <select name="type" class="select">
                <option value="">Any</option>
                @foreach ($types as $val => $label)
                    <option value="{{ $val }}" @selected($filters['type'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-1">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">Any</option>
                @foreach ($statuses as $val => $label)
                    <option value="{{ $val }}" @selected($filters['status'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('expenses.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Date</th>
                    <th>Brand</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th class="text-right">Amount</th>
                    <th class="text-right">Balance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($expenses as $e)
                    <tr class="cursor-pointer" onclick="window.location='{{ route('expenses.show', $e) }}'">
                        <td class="font-mono text-xs text-slate-700">{{ $e->number }}</td>
                        <td class="text-sm text-slate-600">{{ $e->expense_date?->format('M j, Y') }}</td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $e->brand?->color }}"></span>
                                {{ $e->brand?->name }}
                            </span>
                        </td>
                        <td class="text-sm text-slate-600">{{ $e->category?->name ?? '—' }}</td>
                        <td class="text-slate-700">{{ $e->description }}</td>
                        <td class="text-right tabular-nums">{{ number_format($e->amount, 2) }}</td>
                        <td class="text-right tabular-nums {{ $e->balance > 0 ? 'text-amber-700 font-medium' : 'text-slate-500' }}">{{ number_format($e->balance, 2) }}</td>
                        <td><span class="{{ $statusBadge[$e->status] ?? 'badge-draft' }}">{{ $statuses[$e->status] ?? $e->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No expenses yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($expenses as $e)
            <a href="{{ route('expenses.show', $e) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-mono text-sm text-slate-800">{{ $e->number }}</div>
                    <span class="{{ $statusBadge[$e->status] ?? 'badge-draft' }}">{{ $statuses[$e->status] ?? $e->status }}</span>
                </div>
                <div class="text-sm text-slate-700">{{ $e->description }}</div>
                <div class="text-xs text-slate-500">{{ $e->brand?->name }} · {{ $e->expense_date?->format('M j') }}</div>
                <div class="mt-2 flex items-center justify-between">
                    <span class="text-xs text-slate-500">Amount</span>
                    <span class="font-medium tabular-nums">TZS {{ number_format($e->amount, 2) }}</span>
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No expenses.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $expenses->links() }}</div>
@endsection
