@extends('layouts.app')

@section('title', 'Printing jobs')

@php
    $statusBadge = [
        'new_request'             => 'badge bg-sky-100 text-sky-800',
        'quotation_sent'          => 'badge bg-blue-100 text-blue-700',
        'awaiting_payment'        => 'badge-pending',
        'design'                  => 'badge bg-violet-100 text-violet-700',
        'awaiting_approval'       => 'badge-pending',
        'approved'                => 'badge-approved',
        'materials_reserved'      => 'badge bg-indigo-100 text-indigo-700',
        'in_production'           => 'badge bg-amber-100 text-amber-800',
        'ready_delivery'          => 'badge-info',
        'installation_scheduled'  => 'badge bg-cyan-100 text-cyan-800',
        'installed'               => 'badge-paid',
        'awaiting_final_payment'  => 'badge-partial',
        'closed'                  => 'badge bg-emerald-100 text-emerald-800',
        'cancelled'               => 'badge-rejected',
    ];
    $priorityBadge = [
        'normal'  => 'badge bg-slate-100 text-slate-700',
        'urgent'  => 'badge bg-amber-100 text-amber-800',
        'express' => 'badge bg-red-100 text-red-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Printing</h1>
            <p class="text-sm text-slate-500">{{ $jobs->total() }} jobs · production & installation</p>
        </div>
        <a href="{{ route('printing.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            New job
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Total jobs</span><span class="kpi-value">{{ $totals['count'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Open</span><span class="kpi-value">{{ $totals['open'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Revenue</span><span class="kpi-value">TZS {{ number_format($totals['revenue']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Expected profit</span><span class="kpi-value text-emerald-700">TZS {{ number_format($totals['profit']) }}</span></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Number or title…" class="input">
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
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">Any</option>
                @foreach ($statuses as $val => $label)
                    <option value="{{ $val }}" @selected($filters['status'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-1">
            <label class="text-xs text-slate-500">Priority</label>
            <select name="priority" class="select">
                <option value="">Any</option>
                @foreach ($priorities as $val => $label)
                    <option value="{{ $val }}" @selected($filters['priority'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('printing.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Title</th>
                    <th>Brand</th>
                    <th>Client</th>
                    <th>Qty</th>
                    <th>Deadline</th>
                    <th>Priority</th>
                    <th class="text-right">Selling</th>
                    <th class="text-right">Profit</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jobs as $j)
                    <tr class="cursor-pointer" onclick="window.location='{{ route('printing.show', $j) }}'">
                        <td class="font-mono text-xs text-slate-700">{{ $j->number }}</td>
                        <td>
                            <div class="font-medium text-slate-800">{{ $j->title }}</div>
                            <div class="text-xs text-slate-500">{{ $j->service_type }}</div>
                        </td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $j->brand?->color }}"></span>
                                {{ $j->brand?->name }}
                            </span>
                        </td>
                        <td class="text-slate-700">{{ $j->client?->name }}</td>
                        <td class="text-sm text-slate-600 tabular-nums">{{ rtrim(rtrim(number_format($j->quantity, 2), '0'), '.') }}</td>
                        <td class="text-sm text-slate-600">{{ $j->deadline?->format('M j, H:i') ?? '—' }}</td>
                        <td><span class="{{ $priorityBadge[$j->priority] ?? 'badge-draft' }}">{{ $priorities[$j->priority] ?? $j->priority }}</span></td>
                        <td class="text-right tabular-nums">{{ number_format($j->selling_price, 2) }}</td>
                        <td class="text-right tabular-nums {{ $j->expected_profit < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format($j->expected_profit, 2) }}</td>
                        <td><span class="{{ $statusBadge[$j->status] ?? 'badge-draft' }}">{{ $statuses[$j->status] ?? $j->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-10 text-center text-slate-500 text-sm">No printing jobs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($jobs as $j)
            <a href="{{ route('printing.show', $j) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $j->title }}</div>
                    <span class="{{ $statusBadge[$j->status] ?? 'badge-draft' }}">{{ $statuses[$j->status] ?? $j->status }}</span>
                </div>
                <div class="text-xs text-slate-500">{{ $j->number }} · {{ $j->brand?->name }} · {{ $j->client?->name }}</div>
                <div class="mt-2 flex items-center justify-between text-sm">
                    <span class="{{ $priorityBadge[$j->priority] ?? 'badge-draft' }}">{{ $priorities[$j->priority] ?? $j->priority }}</span>
                    <span class="tabular-nums font-medium">TZS {{ number_format($j->selling_price) }}</span>
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No printing jobs.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $jobs->links() }}</div>
@endsection
