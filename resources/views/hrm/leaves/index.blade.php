@extends('layouts.app')

@section('title', 'Leave requests')

@php
    $statusBadge = [
        'pending'   => 'badge-pending',
        'approved'  => 'badge-approved',
        'rejected'  => 'badge bg-red-100 text-red-700',
        'cancelled' => 'badge-rejected',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('hrm.index') }}" class="ico-btn" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">Leave requests</h1>
                <p class="text-sm text-slate-500">{{ $leaves->total() }} total</p>
            </div>
        </div>
        <a href="{{ route('hrm.leaves.create') }}" class="btn-primary">+ New leave request</a>
    </div>

    <div class="grid grid-cols-3 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Pending</span><span class="kpi-value text-amber-700">{{ $totals['pending'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Approved</span><span class="kpi-value text-emerald-700">{{ $totals['approved'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Rejected</span><span class="kpi-value text-red-700">{{ $totals['rejected'] }}</span></div>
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
                @foreach (['pending','approved','rejected','cancelled'] as $s)
                    <option value="{{ $s }}" @selected($filters['status'] === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-4 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('hrm.leaves.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Staff</th><th>Type</th><th>Dates</th><th>Days</th>
                    <th>Reason</th><th>Status</th><th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($leaves as $l)
                    <tr>
                        <td>
                            <div class="font-medium">{{ $l->staff?->full_name }}</div>
                            <div class="text-xs text-slate-500 font-mono">{{ $l->staff?->staff_code }}</div>
                        </td>
                        <td><span class="badge bg-slate-100 text-slate-700">{{ ucfirst($l->leave_type) }}</span></td>
                        <td class="text-sm text-slate-600">{{ $l->start_date?->format('M j') }} → {{ $l->end_date?->format('M j, Y') }}</td>
                        <td class="text-right tabular-nums">{{ $l->total_days }}</td>
                        <td class="text-sm text-slate-700 max-w-xs truncate">{{ $l->reason }}</td>
                        <td><span class="{{ $statusBadge[$l->status] ?? 'badge-draft' }}">{{ ucfirst($l->status) }}</span></td>
                        <td class="text-right whitespace-nowrap">
                            @if ($l->status === 'pending')
                                <form method="POST" action="{{ route('hrm.leaves.approve', $l) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs text-emerald-700 hover:underline">Approve</button>
                                </form>
                                <span class="text-slate-300 mx-1">·</span>
                                <form method="POST" action="{{ route('hrm.leaves.reject', $l) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs text-red-600 hover:underline">Reject</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-500">{{ $l->approvedBy?->name ?? '—' }} · {{ $l->decided_at?->format('M j') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500 text-sm">No leave requests.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $leaves->links() }}</div>
@endsection
