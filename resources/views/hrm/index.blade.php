@extends('layouts.app')

@section('title', 'HRM')

@php
    $statusBadge = [
        'active'     => 'badge-paid',
        'on_leave'   => 'badge-pending',
        'suspended'  => 'badge bg-amber-100 text-amber-800',
        'resigned'   => 'badge bg-stone-100 text-stone-700',
        'terminated' => 'badge-rejected',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">HR Management</h1>
            <p class="text-sm text-slate-500">{{ $staff->total() }} staff · attendance · leave · advances</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('hrm.attendance.index') }}" class="btn-secondary">Attendance</a>
            <a href="{{ route('hrm.leaves.index') }}" class="btn-secondary">Leaves</a>
            <a href="{{ route('hrm.advances.index') }}" class="btn-secondary">Advances</a>
            <a href="{{ route('hrm.staff.create') }}" class="btn-primary">+ New staff</a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Total staff</span><span class="kpi-value">{{ $totals['count'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Active</span><span class="kpi-value text-emerald-700">{{ $totals['active'] }}</span></div>
        <div class="kpi"><span class="kpi-label">On leave</span><span class="kpi-value text-amber-700">{{ $totals['on_leave'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Active payroll</span><span class="kpi-value">TZS {{ number_format($totals['payroll']) }}</span></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name, code, phone, email…" class="input">
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Department</label>
            <select name="department_id" class="select">
                <option value="">All departments</option>
                @foreach ($departments as $d)
                    <option value="{{ $d->id }}" @selected($filters['department'] == $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Brand</label>
            <select name="brand_id" class="select">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brandId'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-1">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">Any</option>
                @foreach (['active','on_leave','suspended','resigned','terminated'] as $s)
                    <option value="{{ $s }}" @selected($filters['status'] === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('hrm.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Position</th>
                    <th>Department</th>
                    <th>Brands</th>
                    <th>Phone</th>
                    <th class="text-right">Salary</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($staff as $s)
                    <tr class="cursor-pointer" onclick="window.location='{{ route('hrm.staff.show', $s) }}'">
                        <td class="font-mono text-xs text-slate-600">{{ $s->staff_code }}</td>
                        <td>
                            <div class="font-medium text-slate-800">{{ $s->full_name }}</div>
                            @if ($s->user) <div class="text-xs text-slate-500">{{ $s->user->name }}</div> @endif
                        </td>
                        <td class="text-slate-700">{{ $s->position }}</td>
                        <td class="text-slate-700">{{ $s->department?->name ?? '—' }}</td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                @foreach ($s->brands->take(3) as $b)
                                    <span class="badge bg-slate-50 text-slate-700">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $b->color }}"></span>
                                        {{ $b->name }}
                                    </span>
                                @endforeach
                                @if ($s->brands->count() > 3) <span class="text-xs text-slate-500">+{{ $s->brands->count() - 3 }}</span> @endif
                            </div>
                        </td>
                        <td class="text-sm text-slate-600">{{ $s->phone }}</td>
                        <td class="text-right tabular-nums">{{ number_format($s->basic_salary) }}</td>
                        <td><span class="{{ $statusBadge[$s->status] ?? 'badge-draft' }}">{{ ucwords(str_replace('_', ' ', $s->status)) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No staff yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($staff as $s)
            <a href="{{ route('hrm.staff.show', $s) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $s->full_name }}</div>
                    <span class="{{ $statusBadge[$s->status] ?? 'badge-draft' }}">{{ ucwords(str_replace('_', ' ', $s->status)) }}</span>
                </div>
                <div class="text-xs text-slate-500">{{ $s->staff_code }} · {{ $s->position }}</div>
                <div class="text-xs text-slate-500">{{ $s->department?->name ?? '—' }}</div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No staff.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $staff->links() }}</div>
@endsection
