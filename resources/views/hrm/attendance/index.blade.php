@extends('layouts.app')

@section('title', 'Attendance')

@php
    $statusBadge = [
        'present'  => 'badge-paid',
        'absent'   => 'badge bg-red-100 text-red-700',
        'late'     => 'badge-pending',
        'half_day' => 'badge-partial',
        'leave'    => 'badge bg-violet-100 text-violet-700',
        'remote'   => 'badge-info',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('hrm.index') }}" class="ico-btn" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">Attendance</h1>
                <p class="text-sm text-slate-500">{{ \Carbon\Carbon::parse($date)->format('l, M j, Y') }} · {{ $rows->total() }} records · {{ $totalActive }} active staff</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-6 gap-2 mb-5">
        @foreach (['present','remote','late','half_day','leave','absent'] as $s)
            <div class="kpi !p-3">
                <span class="kpi-label">{{ ucwords(str_replace('_', ' ', $s)) }}</span>
                <span class="kpi-value !text-xl">{{ $todayCounts[$s] ?? 0 }}</span>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                <div>
                    <label class="text-xs text-slate-500">Date</label>
                    <input type="date" name="date" value="{{ $filters['date'] }}" class="input">
                </div>
                <div>
                    <label class="text-xs text-slate-500">Staff</label>
                    <select name="staff_id" class="select">
                        <option value="">All</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" @selected($filters['staffId'] == $s->id)>{{ $s->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-primary w-full">Filter</button>
                </div>
            </form>

            <div class="hidden md:block table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Staff</th><th>Date</th><th>Check-in</th><th>Check-out</th><th>Status</th><th>Location</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $r)
                            <tr>
                                <td>
                                    <div class="font-medium text-slate-800">{{ $r->staff?->full_name }}</div>
                                    <div class="text-xs text-slate-500 font-mono">{{ $r->staff?->staff_code }}</div>
                                </td>
                                <td class="text-sm text-slate-600">{{ $r->date?->format('M j, Y') }}</td>
                                <td class="text-sm tabular-nums">{{ $r->check_in ?? '—' }}</td>
                                <td class="text-sm tabular-nums">{{ $r->check_out ?? '—' }}</td>
                                <td><span class="{{ $statusBadge[$r->status] ?? 'badge-draft' }}">{{ ucwords(str_replace('_', ' ', $r->status)) }}</span></td>
                                <td class="text-sm text-slate-600">{{ ucfirst($r->work_location) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500 text-sm">No attendance records for this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $rows->links() }}</div>
        </div>

        <div class="card card-pad">
            <h2 class="text-base font-semibold mb-3">Record attendance</h2>
            <form method="POST" action="{{ route('hrm.attendance.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="text-sm text-slate-600">Staff *</label>
                    <select name="staff_id" class="select" required>
                        <option value="">— Select —</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}">{{ $s->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Date *</label>
                    <input type="date" name="date" value="{{ $date }}" class="input" required>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="text-sm text-slate-600">Check-in</label>
                        <input type="time" name="check_in" class="input">
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Check-out</label>
                        <input type="time" name="check_out" class="input">
                    </div>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach (['present','remote','late','half_day','leave','absent'] as $s)
                            <option value="{{ $s }}">{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Work location *</label>
                    <select name="work_location" class="select" required>
                        @foreach (['office','remote','hybrid','field'] as $l)
                            <option value="{{ $l }}">{{ ucfirst($l) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Notes</label>
                    <textarea name="notes" class="input textarea" rows="2"></textarea>
                </div>
                <button type="submit" class="btn-primary w-full">Record</button>
                <p class="text-xs text-slate-500">Existing records for the same staff+date are updated.</p>
            </form>
        </div>
    </div>
@endsection
