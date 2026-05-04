@extends('layouts.app')

@section('title', 'Productivity report')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-4">
        <div>
            <h1 class="text-xl sm:text-2xl">Staff productivity</h1>
            <p class="text-sm text-slate-500">{{ $from }} → {{ $to }} · ranks active staff by combined hours, tasks, comms and money received.</p>
        </div>
        <a href="{{ route('reports.productivity.export', request()->query()) }}" class="btn-secondary">Export CSV</a>
    </div>

    @include('reports._shell')
    @include('reports._date_filter', ['from' => $from, 'to' => $to])

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <input type="hidden" name="from" value="{{ $from }}">
        <input type="hidden" name="to"   value="{{ $to }}">
        <div class="sm:col-span-10">
            <label class="text-xs text-slate-500">Brand</label>
            <select name="brand_id" class="select">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brandId'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end">
            <button type="submit" class="btn-primary w-full">Apply</button>
        </div>
    </form>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Staff active</div><div class="text-lg font-semibold">{{ $totals['staff'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Hours logged</div><div class="text-lg font-semibold">{{ number_format($totals['hours'], 1) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Tasks done</div><div class="text-lg font-semibold text-emerald-700">{{ $totals['tasks_done'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Comms sent</div><div class="text-lg font-semibold text-violet-700">{{ $totals['comms_sent'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Money received</div><div class="text-lg font-semibold">TZS {{ number_format($totals['pay_amount']) }}</div></div>
    </div>

    <div class="card card-pad">
        <h2 class="text-base font-semibold mb-3">Leaderboard</h2>
        @if ($rows->isEmpty())
            <p class="text-sm text-slate-500">No staff records in this window.</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th><th>Staff</th><th>Department</th>
                            <th class="text-right">Hours</th>
                            <th class="text-right">Entries</th>
                            <th class="text-right">Avg ★</th>
                            <th class="text-right">Tasks ✓</th>
                            <th class="text-right">Comms</th>
                            <th class="text-right">Payments</th>
                            <th class="text-right">Amount</th>
                            <th class="text-right">Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $i => $r)
                            <tr class="{{ $i < 3 ? 'bg-emerald-50/30' : '' }}">
                                <td class="text-slate-500 font-mono text-xs">{{ $i + 1 }}</td>
                                <td>
                                    <div class="font-medium text-slate-800">{{ $r['staff']->full_name }}</div>
                                    <div class="text-xs text-slate-500">{{ $r['staff']->position }}</div>
                                </td>
                                <td class="text-sm text-slate-700">{{ $r['staff']->department?->name ?? '—' }}</td>
                                <td class="text-right tabular-nums">{{ number_format($r['hours'], 1) }}</td>
                                <td class="text-right tabular-nums">{{ $r['entries'] }}</td>
                                <td class="text-right tabular-nums">{{ $r['avg_rating'] !== null ? $r['avg_rating'] : '—' }}</td>
                                <td class="text-right tabular-nums text-emerald-700">{{ $r['tasks_done'] }}</td>
                                <td class="text-right tabular-nums text-violet-700">{{ $r['comms_sent'] }}</td>
                                <td class="text-right tabular-nums">{{ $r['pay_count'] }}</td>
                                <td class="text-right tabular-nums">{{ number_format($r['pay_amount']) }}</td>
                                <td class="text-right tabular-nums font-semibold {{ $r['score'] > 0 ? 'text-inteki-700' : 'text-slate-400' }}">{{ $r['score'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-slate-500 mt-3">Score = hours × 5 + tasks ✓ × 4 + comms × 1 + (TZS received ÷ 100k). Tweak weights in <code>ProductivityReportService::build</code>.</p>
        @endif
    </div>
@endsection
