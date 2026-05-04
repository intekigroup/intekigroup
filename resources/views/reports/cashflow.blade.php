@extends('layouts.app')

@section('title', 'Cashflow forecast')

@php
    $kindChip = [
        'invoice'   => 'bg-emerald-50 text-emerald-700',
        'loan'      => 'bg-amber-50 text-amber-700',
        'recurring' => 'bg-violet-50 text-violet-700',
        'payroll'   => 'bg-sky-50 text-sky-700',
        'expense'   => 'bg-slate-100 text-slate-700',
    ];
    $f = $forecast;
    $maxBar = max(1.0, (float) collect($f['by_week'])->flatMap(fn ($w) => [$w['in'], $w['out']])->max());
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-4">
        <div>
            <h1 class="text-xl sm:text-2xl">Cashflow forecast</h1>
            <p class="text-sm text-slate-500">{{ $f['from'] }} → {{ $f['to'] }} · projects expected inflows from invoices and outflows from loans, recurring expenses, payroll, and approved expenses.</p>
        </div>
        <a href="{{ route('reports.cashflow.export', request()->query()) }}" class="btn-secondary">Export CSV</a>
    </div>

    @include('reports._shell')

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">From</label>
            <input type="date" name="from" value="{{ $filters['from'] }}" class="input">
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">To</label>
            <input type="date" name="to" value="{{ $filters['to'] }}" class="input">
        </div>
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Brand</label>
            <select name="brand_id" class="select">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brand_id'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Opening cash (TZS)</label>
            <input type="number" step="0.01" name="opening" value="{{ $filters['opening'] }}" class="input font-mono">
        </div>
        <div class="sm:col-span-2 flex items-end">
            <button type="submit" class="btn-primary w-full">Recalculate</button>
        </div>
    </form>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Expected in</div><div class="text-lg font-semibold text-emerald-700">TZS {{ number_format($f['totals']['in']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Expected out</div><div class="text-lg font-semibold text-red-700">TZS {{ number_format($f['totals']['out']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Net</div><div class="text-lg font-semibold {{ $f['totals']['net'] >= 0 ? 'text-emerald-700' : 'text-red-700' }}">TZS {{ number_format($f['totals']['net']) }}</div></div>
        <div class="card card-pad">
            <div class="text-xs text-slate-500">Lowest projected balance</div>
            <div class="text-lg font-semibold {{ $f['totals']['lowest'] < 0 ? 'text-red-700' : 'text-slate-800' }}">TZS {{ number_format($f['totals']['lowest']) }}</div>
            @if ($f['totals']['lowest_day']) <div class="text-xs text-slate-500">on {{ $f['totals']['lowest_day'] }}</div> @endif
        </div>
    </div>

    @if ($f['by_week']->isNotEmpty())
        <div class="card card-pad mb-4">
            <h2 class="text-base font-semibold mb-3">Weekly inflows vs outflows</h2>
            <div class="space-y-2">
                @foreach ($f['by_week'] as $w)
                    @php $inPct = (int) round(($w['in'] / $maxBar) * 100); $outPct = (int) round(($w['out'] / $maxBar) * 100); @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="text-slate-700">Week of {{ $w['start'] }}</span>
                            <span class="text-slate-500 font-mono">in {{ number_format($w['in']) }} · out {{ number_format($w['out']) }} · net <span class="{{ $w['net'] >= 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ number_format($w['net']) }}</span></span>
                        </div>
                        <div class="grid grid-cols-2 gap-1">
                            <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-emerald-500" style="width:{{ max(2, $inPct) }}%"></div>
                            </div>
                            <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-red-500" style="width:{{ max(2, $outPct) }}%"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card card-pad mb-4">
        <h2 class="text-base font-semibold mb-3">Event timeline</h2>
        @if ($f['events']->isEmpty())
            <p class="text-sm text-slate-500">No projected events in this window.</p>
        @else
            @php $grouped = $f['events']->groupBy('date'); @endphp
            <div class="space-y-3">
                @foreach ($grouped as $date => $rows)
                    @php
                        $in = (float) $rows->where('direction', 'in')->sum('amount');
                        $out = (float) $rows->where('direction', 'out')->sum('amount');
                        $net = $in - $out;
                    @endphp
                    <div class="border border-surface-border rounded-lg p-3">
                        <div class="flex items-center justify-between mb-2">
                            <div class="font-medium text-slate-800">{{ \Carbon\Carbon::parse($date)->format('D, j M Y') }}</div>
                            <div class="text-xs text-slate-500 font-mono">
                                in <span class="text-emerald-700">{{ number_format($in) }}</span>
                                · out <span class="text-red-700">{{ number_format($out) }}</span>
                                · net <span class="{{ $net >= 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ number_format($net) }}</span>
                            </div>
                        </div>
                        <ul class="space-y-1.5">
                            @foreach ($rows as $e)
                                <li class="flex items-center justify-between gap-3 text-sm">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="badge {{ $kindChip[$e['kind']] ?? 'bg-slate-100 text-slate-700' }} !text-[10px]">{{ $e['kind'] }}</span>
                                        @if ($e['route'])
                                            <a href="{{ $e['route_id'] ? route($e['route'], $e['route_id']) : route($e['route']) }}" class="text-slate-800 hover:text-inteki-700 truncate">{{ $e['label'] }}</a>
                                        @else
                                            <span class="text-slate-800 truncate">{{ $e['label'] }}</span>
                                        @endif
                                        @if ($e['brand']) <span class="text-xs text-slate-500">· {{ $e['brand'] }}</span> @endif
                                    </div>
                                    <span class="font-mono tabular-nums {{ $e['direction'] === 'in' ? 'text-emerald-700' : 'text-red-700' }}">{{ $e['direction'] === 'in' ? '+' : '−' }} {{ number_format($e['amount']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card card-pad">
        <h2 class="text-base font-semibold mb-3">Daily running balance</h2>
        <div class="table-wrap">
            <table class="data-table text-xs">
                <thead><tr><th>Date</th><th class="text-right">In</th><th class="text-right">Out</th><th class="text-right">Net</th><th class="text-right">Running</th></tr></thead>
                <tbody>
                    @foreach ($f['by_day'] as $d)
                        <tr>
                            <td>{{ $d['date'] }}</td>
                            <td class="text-right tabular-nums text-emerald-700">{{ number_format($d['in']) }}</td>
                            <td class="text-right tabular-nums text-red-700">{{ number_format($d['out']) }}</td>
                            <td class="text-right tabular-nums {{ $d['net'] >= 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ number_format($d['net']) }}</td>
                            <td class="text-right tabular-nums font-medium {{ $d['running'] < 0 ? 'text-red-700' : 'text-slate-800' }}">{{ number_format($d['running']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
