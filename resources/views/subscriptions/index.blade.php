@extends('layouts.app')

@section('title', 'Subscriptions')

@php
    $statusBadge = [
        'draft'     => 'badge-draft',
        'trial'     => 'badge bg-violet-100 text-violet-700',
        'active'    => 'badge-paid',
        'due_soon'  => 'badge-pending',
        'overdue'   => 'badge-overdue',
        'suspended' => 'badge bg-amber-100 text-amber-800',
        'cancelled' => 'badge-rejected',
        'expired'   => 'badge bg-stone-100 text-stone-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Subscriptions</h1>
            <p class="text-sm text-slate-500">{{ $subs->total() }} total · recurring SaaS billing</p>
        </div>
        <a href="{{ route('subscriptions.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            New subscription
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Total</span><span class="kpi-value">{{ $totals['count'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Active</span><span class="kpi-value text-emerald-700">{{ $totals['active'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Overdue</span><span class="kpi-value text-red-700">{{ $totals['overdue'] }}</span></div>
        <div class="kpi"><span class="kpi-label">MRR</span><span class="kpi-value">TZS {{ number_format($totals['mrr']) }}</span></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Number, package or client…" class="input">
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
            <label class="text-xs text-slate-500">Product</label>
            <select name="product" class="select">
                <option value="">Any</option>
                @foreach ($products as $val => $label)
                    <option value="{{ $val }}" @selected($filters['product'] === $val)>{{ $label }}</option>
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
            <a href="{{ route('subscriptions.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Product</th>
                    <th>Package</th>
                    <th>Brand</th>
                    <th>Client</th>
                    <th>Cycle</th>
                    <th>Expiry</th>
                    <th class="text-right">Fee</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($subs as $s)
                    @php $expiringSoon = $s->expiry_date && $s->expiry_date->between(now(), now()->addDays(14)); @endphp
                    <tr class="cursor-pointer" onclick="window.location='{{ route('subscriptions.show', $s) }}'">
                        <td class="font-mono text-xs text-slate-700">{{ $s->number }}</td>
                        <td><span class="badge bg-slate-100 text-slate-700">{{ $products[$s->product] ?? $s->product }}</span></td>
                        <td class="text-slate-700">{{ $s->package }}</td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $s->brand?->color }}"></span>
                                {{ $s->brand?->name }}
                            </span>
                        </td>
                        <td class="text-slate-700">{{ $s->client?->name }}</td>
                        <td class="text-sm text-slate-600">{{ ucfirst($s->billing_cycle) }}</td>
                        <td class="text-sm {{ $s->expiry_date?->isPast() ? 'text-red-700 font-medium' : ($expiringSoon ? 'text-amber-700' : 'text-slate-600') }}">
                            {{ $s->expiry_date?->format('M j, Y') ?? '—' }}
                        </td>
                        <td class="text-right tabular-nums">{{ number_format($s->subscription_fee) }}</td>
                        <td><span class="{{ $statusBadge[$s->status] ?? 'badge-draft' }}">{{ $statuses[$s->status] ?? $s->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center text-slate-500 text-sm">No subscriptions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($subs as $s)
            <a href="{{ route('subscriptions.show', $s) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $s->package }}</div>
                    <span class="{{ $statusBadge[$s->status] ?? 'badge-draft' }}">{{ $statuses[$s->status] ?? $s->status }}</span>
                </div>
                <div class="text-xs text-slate-500">{{ $s->number }} · {{ $s->client?->name }}</div>
                <div class="text-xs text-slate-500">{{ $products[$s->product] ?? $s->product }} · {{ ucfirst($s->billing_cycle) }} · expires {{ $s->expiry_date?->format('M j') }}</div>
                <div class="mt-2 flex items-center justify-between">
                    <span class="text-xs text-slate-500">Fee</span>
                    <span class="font-medium tabular-nums">TZS {{ number_format($s->subscription_fee) }}</span>
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No subscriptions.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $subs->links() }}</div>
@endsection
