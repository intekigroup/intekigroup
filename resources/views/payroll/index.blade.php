@extends('layouts.app')

@section('title', 'Payroll')

@php
    $statusBadge = [
        'draft'            => 'badge-draft',
        'pending_approval' => 'badge-pending',
        'approved'         => 'badge-approved',
        'partial'          => 'badge-partial',
        'paid'             => 'badge-paid',
        'rejected'         => 'badge bg-red-100 text-red-700',
        'locked'           => 'badge bg-stone-100 text-stone-700',
        'cancelled'        => 'badge-rejected',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Payroll</h1>
            <p class="text-sm text-slate-500">{{ $runs->total() }} payroll runs · monthly processing</p>
        </div>
        <a href="{{ route('payroll.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            New payroll run
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Total runs</span><span class="kpi-value">{{ $totals['count'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Pending</span><span class="kpi-value text-amber-700">{{ $totals['pending'] }}</span></div>
        <div class="kpi"><span class="kpi-label">All-time gross</span><span class="kpi-value">TZS {{ number_format($totals['gross']) }}</span></div>
        <div class="kpi"><span class="kpi-label">All-time net</span><span class="kpi-value text-emerald-700">TZS {{ number_format($totals['net']) }}</span></div>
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
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">Any</option>
                @foreach ($statuses as $val => $label)
                    <option value="{{ $val }}" @selected($filters['status'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-4 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('payroll.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th><th>Period</th><th>Brand</th><th class="text-right">Lines</th>
                    <th class="text-right">Gross</th><th class="text-right">Deductions</th><th class="text-right">Net</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($runs as $r)
                    <tr class="cursor-pointer" onclick="window.location='{{ route('payroll.show', $r) }}'">
                        <td class="font-mono text-xs text-slate-700">{{ $r->number }}</td>
                        <td class="font-medium">{{ $r->period_month?->format('F Y') }}</td>
                        <td>
                            @if ($r->brand)
                                <span class="badge bg-slate-50 text-slate-700">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $r->brand->color }}"></span>
                                    {{ $r->brand->name }}
                                </span>
                            @else
                                <span class="text-xs text-slate-500">All brands</span>
                            @endif
                        </td>
                        <td class="text-right tabular-nums">{{ $r->lines_count }}</td>
                        <td class="text-right tabular-nums">{{ number_format($r->gross_total) }}</td>
                        <td class="text-right tabular-nums">{{ number_format($r->deduction_total) }}</td>
                        <td class="text-right tabular-nums font-medium text-emerald-700">{{ number_format($r->net_total) }}</td>
                        <td>
                            <span class="{{ $statusBadge[$r->status] ?? 'badge-draft' }}">{{ $statuses[$r->status] ?? $r->status }}</span>
                            @if ($r->is_locked) <span class="ml-1 text-[10px] text-slate-500">🔒</span> @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No payroll runs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($runs as $r)
            <a href="{{ route('payroll.show', $r) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium">{{ $r->period_month?->format('F Y') }}</div>
                    <span class="{{ $statusBadge[$r->status] ?? 'badge-draft' }}">{{ $statuses[$r->status] ?? $r->status }}</span>
                </div>
                <div class="text-xs text-slate-500">{{ $r->number }} · {{ $r->lines_count }} lines</div>
                <div class="mt-2 flex items-center justify-between">
                    <span class="text-xs text-slate-500">Net</span>
                    <span class="font-medium tabular-nums text-emerald-700">TZS {{ number_format($r->net_total) }}</span>
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No payroll runs.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $runs->links() }}</div>
@endsection
