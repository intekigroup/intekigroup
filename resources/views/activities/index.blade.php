@extends('layouts.app')

@section('title', 'Activities')

@php
    $statusBadge = [
        'draft'     => 'badge-draft',
        'submitted' => 'badge-pending',
        'reviewed'  => 'badge bg-blue-100 text-blue-700',
        'approved'  => 'badge-paid',
        'returned'  => 'badge bg-amber-100 text-amber-800',
        'rejected'  => 'badge bg-red-100 text-red-700',
        'locked'    => 'badge bg-stone-100 text-stone-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Activities</h1>
            <p class="text-sm text-slate-500">{{ $activities->total() }} entries · daily work logs</p>
        </div>
        <a href="{{ route('activities.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            Log activity
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Total entries</span><span class="kpi-value">{{ $totals['count'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Submitted</span><span class="kpi-value text-amber-700">{{ $totals['submitted'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Need support</span><span class="kpi-value text-red-700">{{ $totals['support'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Hours this week</span><span class="kpi-value">{{ rtrim(rtrim(number_format($totals['hours_week'], 2), '0'), '.') }}</span></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Number or summary…" class="input">
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Staff</label>
            <select name="staff_id" class="select">
                <option value="">All staff</option>
                @foreach ($staff as $s)
                    <option value="{{ $s->id }}" @selected($filters['staffId'] == $s->id)>{{ $s->full_name }}</option>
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
        <div class="sm:col-span-1">
            <label class="text-xs text-slate-500">Date</label>
            <input type="date" name="date" value="{{ $filters['date'] }}" class="input">
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('activities.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Date</th>
                    <th>Staff</th>
                    <th>Brand</th>
                    <th>Type</th>
                    <th>Hours</th>
                    <th>Summary</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activities as $a)
                    <tr class="cursor-pointer" onclick="window.location='{{ route('activities.show', $a) }}'">
                        <td class="font-mono text-xs text-slate-700">{{ $a->number }}</td>
                        <td class="text-sm text-slate-600">{{ $a->activity_date?->format('M j, Y') }}</td>
                        <td>
                            <div class="font-medium">{{ $a->staff?->full_name ?? '—' }}</div>
                            @if ($a->staff) <div class="text-xs text-slate-500 font-mono">{{ $a->staff->staff_code }}</div> @endif
                        </td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $a->brand?->color }}"></span>
                                {{ $a->brand?->name }}
                            </span>
                        </td>
                        <td><span class="badge bg-slate-100 text-slate-700">{{ $types[$a->activity_type] ?? $a->activity_type }}</span></td>
                        <td class="text-right tabular-nums">{{ rtrim(rtrim(number_format($a->hours_logged, 2), '0'), '.') }}</td>
                        <td class="text-sm text-slate-700 max-w-md truncate">
                            {{ $a->summary }}
                            @if ($a->support_needed) <span class="ml-1 text-red-700">⚠</span> @endif
                        </td>
                        <td><span class="{{ $statusBadge[$a->status] ?? 'badge-draft' }}">{{ $statuses[$a->status] ?? $a->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No activities yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($activities as $a)
            <a href="{{ route('activities.show', $a) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $a->staff?->full_name ?? 'Unknown' }}</div>
                    <span class="{{ $statusBadge[$a->status] ?? 'badge-draft' }}">{{ $statuses[$a->status] ?? $a->status }}</span>
                </div>
                <div class="text-xs text-slate-500">{{ $a->activity_date?->format('M j') }} · {{ $types[$a->activity_type] ?? $a->activity_type }} · {{ rtrim(rtrim(number_format($a->hours_logged, 2), '0'), '.') }}h</div>
                <div class="text-sm text-slate-700 mt-1 line-clamp-2">{{ $a->summary }}</div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No activities.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $activities->links() }}</div>
@endsection
