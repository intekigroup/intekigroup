@extends('layouts.app')

@section('title', 'Payments')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Payments</h1>
            <p class="text-sm text-slate-500">{{ $totals['count'] }} total · cash & bank receipts</p>
        </div>
        <a href="{{ route('payments.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            Record payment
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Total collected</span><span class="kpi-value">TZS {{ number_format($totals['collected']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Today</span><span class="kpi-value">TZS {{ number_format($totals['today']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Records</span><span class="kpi-value">{{ $totals['count'] }}</span></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Number, reference, invoice, client…" class="input">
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
            <label class="text-xs text-slate-500">Method</label>
            <select name="method" class="select">
                <option value="">Any</option>
                @foreach ($methods as $val => $label)
                    <option value="{{ $val }}" @selected($filters['method'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('payments.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Date</th>
                    <th>Brand</th>
                    <th>Invoice</th>
                    <th>Client</th>
                    <th>Method</th>
                    <th>Reference</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $p)
                    <tr class="cursor-pointer" onclick="window.location='{{ route('payments.show', $p) }}'">
                        <td class="font-mono text-xs text-slate-700">{{ $p->number }}</td>
                        <td class="text-sm text-slate-600">{{ $p->payment_date?->format('M j, Y') }}</td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $p->brand?->color }}"></span>
                                {{ $p->brand?->name }}
                            </span>
                        </td>
                        <td class="font-mono text-xs text-slate-700">{{ $p->invoice?->number }}</td>
                        <td class="text-slate-700">{{ $p->client?->name }}</td>
                        <td><span class="badge bg-slate-100 text-slate-700">{{ $methods[$p->method] ?? $p->method }}</span></td>
                        <td class="text-sm text-slate-600">{{ $p->reference ?? '—' }}</td>
                        <td class="text-right tabular-nums font-medium text-emerald-700">{{ number_format($p->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No payments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($payments as $p)
            <a href="{{ route('payments.show', $p) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-mono text-sm text-slate-800">{{ $p->number }}</div>
                    <span class="badge bg-slate-100 text-slate-700">{{ $methods[$p->method] ?? $p->method }}</span>
                </div>
                <div class="text-sm text-slate-700">{{ $p->client?->name }}</div>
                <div class="text-xs text-slate-500">{{ $p->invoice?->number }} · {{ $p->payment_date?->format('M j') }}</div>
                <div class="mt-2 flex items-center justify-between">
                    <span class="text-xs text-slate-500">Amount</span>
                    <span class="font-medium tabular-nums text-emerald-700">TZS {{ number_format($p->amount, 2) }}</span>
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No payments.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
