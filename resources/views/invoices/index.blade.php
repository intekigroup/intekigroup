@extends('layouts.app')

@section('title', 'Invoices')

@php
    $statusBadge = [
        'draft'            => 'badge-draft',
        'pending_approval' => 'badge-pending',
        'approved'         => 'badge-approved',
        'sent'             => 'badge bg-blue-100 text-blue-700',
        'viewed'           => 'badge bg-sky-100 text-sky-800',
        'partial'          => 'badge-partial',
        'paid'             => 'badge-paid',
        'overdue'          => 'badge-overdue',
        'cancelled'        => 'badge-rejected',
        'refunded'         => 'badge bg-fuchsia-100 text-fuchsia-700',
        'written_off'      => 'badge bg-stone-100 text-stone-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Invoices</h1>
            <p class="text-sm text-slate-500">{{ $invoices->total() }} total · billing & receivables</p>
        </div>
        <a href="{{ route('invoices.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            New invoice
        </a>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Invoiced</span><span class="kpi-value">TZS {{ number_format($totals['invoiced']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Paid</span><span class="kpi-value">TZS {{ number_format($totals['paid']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Outstanding</span><span class="kpi-value">TZS {{ number_format($totals['balance']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Overdue</span><span class="kpi-value text-red-700">TZS {{ number_format($totals['overdue']) }}</span></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Number or client…" class="input">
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
            <a href="{{ route('invoices.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Type</th>
                    <th>Brand</th>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Due</th>
                    <th class="text-right">Total</th>
                    <th class="text-right">Balance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $i)
                    <tr class="cursor-pointer" onclick="window.location='{{ route('invoices.show', $i) }}'">
                        <td class="font-mono text-xs text-slate-700">{{ $i->number }}</td>
                        <td><span class="badge bg-slate-100 text-slate-700">{{ $types[$i->invoice_type] ?? $i->invoice_type }}</span></td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $i->brand?->color }}"></span>
                                {{ $i->brand?->name }}
                            </span>
                        </td>
                        <td class="text-slate-700">{{ $i->client?->name ?? '—' }}</td>
                        <td class="text-sm text-slate-600">{{ $i->invoice_date?->format('M j, Y') }}</td>
                        <td class="text-sm text-slate-600">{{ $i->due_date?->format('M j, Y') }}</td>
                        <td class="text-right tabular-nums">{{ number_format($i->grand_total) }}</td>
                        <td class="text-right tabular-nums {{ $i->balance > 0 ? 'text-amber-700 font-medium' : 'text-slate-500' }}">{{ number_format($i->balance) }}</td>
                        <td><span class="{{ $statusBadge[$i->status] ?? 'badge-draft' }}">{{ $statuses[$i->status] ?? $i->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center text-slate-500 text-sm">No invoices yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($invoices as $i)
            <a href="{{ route('invoices.show', $i) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium font-mono text-sm text-slate-800">{{ $i->number }}</div>
                    <span class="{{ $statusBadge[$i->status] ?? 'badge-draft' }}">{{ $statuses[$i->status] ?? $i->status }}</span>
                </div>
                <div class="text-sm text-slate-700">{{ $i->client?->name }}</div>
                <div class="text-xs text-slate-500">{{ $i->brand?->name }} · due {{ $i->due_date?->format('M j') }}</div>
                <div class="mt-2 flex items-center justify-between">
                    <span class="text-xs text-slate-500">Balance</span>
                    <span class="font-medium tabular-nums {{ $i->balance > 0 ? 'text-amber-700' : '' }}">TZS {{ number_format($i->balance) }}</span>
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No invoices.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $invoices->links() }}</div>
@endsection
