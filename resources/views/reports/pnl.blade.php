@extends('layouts.app')

@section('title', 'Profit & Loss')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-4">
        <div>
            <h1 class="text-xl sm:text-2xl">Profit & Loss</h1>
            <p class="text-sm text-slate-500">
                {{ $from }} → {{ $to }} ·
                @if ($activeBrand) <strong>{{ $activeBrand->name }}</strong> only @else All brands @endif
                · monthly columns, drill rows.
            </p>
        </div>
        <a href="{{ route('reports.pnl.export', request()->query()) }}" class="btn-secondary">Export CSV</a>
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

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Revenue</div><div class="text-lg font-semibold text-emerald-700">TZS {{ number_format($data['totals']['revenue']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Expenses</div><div class="text-lg font-semibold text-amber-700">TZS {{ number_format($data['totals']['expenses']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Payroll</div><div class="text-lg font-semibold text-violet-700">TZS {{ number_format($data['totals']['payroll']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Loan interest</div><div class="text-lg font-semibold text-red-700">TZS {{ number_format($data['totals']['loan_interest']) }}</div></div>
    </div>

    <div class="card card-pad">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-semibold">Monthly statement</h2>
            <span class="text-sm text-slate-500">Net profit window: <strong class="{{ $data['net_total'] >= 0 ? 'text-emerald-700' : 'text-red-700' }}">TZS {{ number_format($data['net_total']) }}</strong></span>
        </div>
        <div class="table-wrap">
            <table class="data-table text-xs">
                <thead>
                    <tr>
                        <th class="sticky left-0 bg-white z-10">Line</th>
                        @foreach ($data['month_labels'] as $label)
                            <th class="text-right whitespace-nowrap">{{ $label }}</th>
                        @endforeach
                        <th class="text-right whitespace-nowrap">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data['rows'] as $r)
                        <tr>
                            <td class="sticky left-0 bg-white z-10">
                                @if ($r['drill'])
                                    <a href="{{ $r['drill'] }}" class="text-slate-800 hover:text-inteki-700 {{ $r['color'] }}">{{ $r['label'] }}</a>
                                @else
                                    <span class="{{ $r['color'] }}">{{ $r['label'] }}</span>
                                @endif
                            </td>
                            @foreach ($data['months'] as $ym)
                                @php $v = (float) ($r['by_month'][$ym] ?? 0); @endphp
                                <td class="text-right tabular-nums {{ $v == 0 ? 'text-slate-300' : '' }}">{{ $v == 0 ? '—' : number_format($v) }}</td>
                            @endforeach
                            <td class="text-right tabular-nums font-semibold {{ $r['color'] }}">{{ number_format($r['total']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="border-t-2 border-slate-300 font-bold">
                        <td class="sticky left-0 bg-white z-10">Net profit</td>
                        @foreach ($data['months'] as $ym)
                            @php $v = (float) ($data['net_by_month'][$ym] ?? 0); @endphp
                            <td class="text-right tabular-nums {{ $v < 0 ? 'text-red-700' : ($v > 0 ? 'text-emerald-700' : 'text-slate-400') }}">{{ number_format($v) }}</td>
                        @endforeach
                        <td class="text-right tabular-nums {{ $data['net_total'] < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format($data['net_total']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="text-xs text-slate-500 mt-3">
            Revenue = invoice grand totals (excludes cancelled / refunded / written-off / converted proformas to avoid double-count).
            Expenses = posted expenses by category group. Payroll = net total per period_month.
            Loan interest = interest portion of repayments (principal is not P&L, only cashflow).
            For pure cash view see <a href="{{ route('reports.cashflow') }}" class="text-inteki-700 hover:underline">Cashflow</a>.
        </p>
    </div>
@endsection
