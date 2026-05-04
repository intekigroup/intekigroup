@extends('layouts.app')

@section('title', 'Activity Report')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-semibold">Activity Report</h1>
        <p class="text-sm text-slate-500">Staff activity, hours, and support needs.</p>
    </div>

    @include('reports._shell')
    @include('reports._date_filter', ['from' => $from, 'to' => $to])

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-5">
        <div class="kpi"><span class="kpi-label">Entries</span><span class="kpi-value">{{ $totals['entries'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Hours</span><span class="kpi-value">{{ number_format($totals['hours'], 1) }}</span></div>
        <div class="kpi"><span class="kpi-label">Support needed</span><span class="kpi-value">{{ $totals['support'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Submitted</span><span class="kpi-value">{{ $totals['submitted'] }}</span></div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        <section class="card card-pad">
            <h2 class="text-base mb-4">By staff</h2>
            <div class="space-y-3">
                @forelse ($byStaff as $row)
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span>{{ $row->staff?->full_name ?? 'Unassigned' }}</span>
                            <span>{{ number_format((float) $row->hours, 1) }}h</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-inteki-600" style="width: {{ max(2, ((float) $row->hours / $maxHours) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No activity entries in this period.</p>
                @endforelse
            </div>
        </section>

        <section class="card card-pad">
            <h2 class="text-base mb-4">By type</h2>
            <div class="space-y-3">
                @forelse ($byType as $row)
                    <div class="flex justify-between text-sm">
                        <span>{{ ucfirst(str_replace('_', ' ', $row->activity_type)) }}</span>
                        <span>{{ number_format((float) $row->hours, 1) }}h / {{ $row->entries }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No activity type data.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
