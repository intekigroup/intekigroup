@extends('layouts.app')

@section('title', 'Daily activities · ' . $date)

@php
    $statusChip = [
        'draft'     => 'bg-slate-100 text-slate-600',
        'submitted' => 'bg-sky-50 text-sky-700',
        'reviewed'  => 'bg-violet-50 text-violet-700',
        'approved'  => 'bg-emerald-50 text-emerald-700',
        'returned'  => 'bg-amber-50 text-amber-700',
        'rejected'  => 'bg-red-50 text-red-700',
        'locked'    => 'bg-slate-200 text-slate-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('reports.index') }}" class="ico-btn" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">Daily activities</h1>
                <p class="text-sm text-slate-500">{{ \Carbon\Carbon::parse($date)->format('l, j M Y') }} · end-of-day rollup of staff activity logs</p>
            </div>
        </div>
        <a href="{{ route('reports.activitiesDaily.export', request()->query()) }}" class="btn-secondary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
            Export CSV
        </a>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Date</label>
            <input type="date" name="date" value="{{ $date }}" class="input">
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
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Department</label>
            <select name="department_id" class="select">
                <option value="">All departments</option>
                @foreach ($departments as $d)
                    <option value="{{ $d->id }}" @selected($filters['departmentId'] == $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Staff</label>
            <select name="staff_id" class="select">
                <option value="">Anyone</option>
                @foreach ($staffOptions as $s)
                    <option value="{{ $s->id }}" @selected($filters['staffId'] == $s->id)>{{ $s->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-12 flex items-end gap-2">
            <button type="submit" class="btn-primary">Apply</button>
            <a href="{{ route('reports.activitiesDaily') }}" class="btn-secondary">Reset</a>
        </div>
    </form>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Staff active</div><div class="text-lg font-semibold">{{ $totals['staff'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Entries</div><div class="text-lg font-semibold">{{ $totals['entries'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Hours logged</div><div class="text-lg font-semibold">{{ number_format($totals['hours'], 1) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Submitted</div><div class="text-lg font-semibold text-emerald-700">{{ $totals['submitted'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Need support</div><div class="text-lg font-semibold text-amber-700">{{ $totals['support'] }}</div></div>
    </div>

    @if ($byType->isNotEmpty())
        <div class="card card-pad mb-4">
            <h2 class="text-base font-semibold mb-3">Hours by activity type</h2>
            @php $maxTypeHours = max(0.1, (float) collect($byType)->max('hours')); @endphp
            <div class="space-y-2">
                @foreach ($byType as $type => $info)
                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="text-slate-700">{{ ucwords(str_replace('_', ' ', $type)) }}</span>
                            <span class="text-slate-500 font-mono">{{ number_format($info['hours'], 1) }}h · {{ $info['count'] }} entries</span>
                        </div>
                        <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-inteki-500" style="width:{{ max(2, ($info['hours'] / $maxTypeHours) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @forelse ($byStaff as $row)
        <div class="card card-pad mb-3">
            <div class="flex items-start justify-between flex-wrap gap-2 mb-3">
                <div>
                    <div class="font-semibold text-slate-800">{{ $row['staff_name'] }}</div>
                    <div class="text-xs text-slate-500">{{ $row['position'] }}</div>
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <span class="badge bg-slate-50 text-slate-700">{{ number_format($row['hours'], 1) }}h</span>
                    <span class="badge bg-slate-50 text-slate-700">{{ $row['entries'] }} entries</span>
                    <span class="badge {{ $row['submitted'] === $row['entries'] && $row['entries'] > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                        {{ $row['submitted'] }}/{{ $row['entries'] }} submitted
                    </span>
                    @if ($row['support'] > 0)
                        <span class="badge bg-amber-50 text-amber-700">{{ $row['support'] }} need support</span>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table text-xs">
                    <thead>
                        <tr>
                            <th>Time</th><th>Type</th><th>Brand</th><th class="text-right">Hours</th><th>Status</th><th>Summary</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($row['rows'] as $a)
                            <tr class="align-top">
                                <td class="whitespace-nowrap text-slate-600">
                                    {{ $a->start_time ? substr($a->start_time, 0, 5) : '—' }}
                                    @if ($a->end_time) → {{ substr($a->end_time, 0, 5) }} @endif
                                </td>
                                <td>{{ ucwords(str_replace('_', ' ', $a->activity_type)) }}</td>
                                <td>
                                    @if ($a->brand)
                                        <span class="badge bg-slate-50 text-slate-700">
                                            <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $a->brand->color }}"></span>
                                            {{ $a->brand->name }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-right tabular-nums">{{ number_format((float) $a->hours_logged, 1) }}</td>
                                <td><span class="badge {{ $statusChip[$a->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $a->status }}</span></td>
                                <td class="max-w-[24rem]">
                                    <div class="text-slate-800">{{ \Illuminate\Support\Str::limit($a->summary, 120) }}</div>
                                    @if ($a->next_action)
                                        <div class="text-xs text-slate-500 mt-0.5">Next: {{ \Illuminate\Support\Str::limit($a->next_action, 80) }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="card card-pad text-center text-slate-500 text-sm">No activities logged for {{ $date }}.</div>
    @endforelse
@endsection
