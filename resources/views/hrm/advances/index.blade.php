@extends('layouts.app')

@section('title', 'Staff advances')

@php
    $statusBadge = [
        'pending'   => 'badge-pending',
        'approved'  => 'badge-approved',
        'rejected'  => 'badge bg-red-100 text-red-700',
        'paid'      => 'badge-paid',
        'settled'   => 'badge bg-emerald-100 text-emerald-800',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('hrm.index') }}" class="ico-btn" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">Staff advances</h1>
                <p class="text-sm text-slate-500">{{ $advances->total() }} total</p>
            </div>
        </div>
        <a href="{{ route('hrm.advances.create') }}" class="btn-primary">+ Request advance</a>
    </div>

    <div class="grid grid-cols-3 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Pending</span><span class="kpi-value text-amber-700">TZS {{ number_format($totals['pending']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Outstanding</span><span class="kpi-value">TZS {{ number_format($totals['outstanding']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Total paid</span><span class="kpi-value text-emerald-700">TZS {{ number_format($totals['paid_total']) }}</span></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Staff</label>
            <select name="staff_id" class="select">
                <option value="">All staff</option>
                @foreach ($staff as $s)
                    <option value="{{ $s->id }}" @selected($filters['staffId'] == $s->id)>{{ $s->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">Any</option>
                @foreach (['pending','approved','rejected','paid','settled'] as $s)
                    <option value="{{ $s }}" @selected($filters['status'] === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-4 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('hrm.advances.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th><th>Staff</th><th>Reason</th>
                    <th class="text-right">Amount</th><th class="text-right">Outstanding</th>
                    <th>Deduction</th><th>Status</th><th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($advances as $a)
                    <tr>
                        <td class="font-mono text-xs text-slate-700">{{ $a->number }}</td>
                        <td>
                            <div class="font-medium">{{ $a->staff?->full_name }}</div>
                            <div class="text-xs text-slate-500 font-mono">{{ $a->staff?->staff_code }}</div>
                        </td>
                        <td class="text-sm text-slate-700 max-w-xs truncate">{{ $a->reason }}</td>
                        <td class="text-right tabular-nums">{{ number_format($a->amount, 2) }}</td>
                        <td class="text-right tabular-nums {{ $a->outstanding > 0 ? 'text-amber-700' : 'text-slate-500' }}">{{ number_format($a->outstanding, 2) }}</td>
                        <td class="text-xs text-slate-600">{{ ucfirst($a->deduction_method) }} · {{ $a->deduction_month?->format('M Y') }}</td>
                        <td><span class="{{ $statusBadge[$a->status] ?? 'badge-draft' }}">{{ ucfirst($a->status) }}</span></td>
                        <td class="text-right whitespace-nowrap">
                            @if ($a->status === 'pending')
                                <form method="POST" action="{{ route('hrm.advances.approve', $a) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs text-emerald-700 hover:underline">Approve</button>
                                </form>
                            @endif
                            @if (in_array($a->status, ['approved','pending']))
                                <span class="text-slate-300 mx-1">·</span>
                                <form method="POST" action="{{ route('hrm.advances.markPaid', $a) }}" class="inline" onsubmit="return confirm('Mark as paid?');">
                                    @csrf
                                    <button type="submit" class="text-xs text-inteki-700 hover:underline">Mark paid</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No advances yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $advances->links() }}</div>
@endsection
