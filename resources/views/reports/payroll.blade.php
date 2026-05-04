@extends('layouts.app')

@section('title', 'Payroll Report')

@section('content')
    <div class="mb-5 flex items-end justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Payroll Report</h1>
            <p class="text-sm text-slate-500">Payroll totals by month and brand.</p>
        </div>
        @can('report.export')
            <a href="{{ route('reports.payroll.export', request()->query()) }}" class="btn-secondary">Export CSV</a>
        @endcan
    </div>

    @include('reports._shell')
    @include('reports._date_filter', ['from' => $from, 'to' => $to])

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-5">
        <div class="kpi"><span class="kpi-label">Runs</span><span class="kpi-value">{{ $totals['runs'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Gross</span><span class="kpi-value">TZS {{ number_format($totals['gross'], 2) }}</span></div>
        <div class="kpi"><span class="kpi-label">Deductions</span><span class="kpi-value">TZS {{ number_format($totals['deductions'], 2) }}</span></div>
        <div class="kpi"><span class="kpi-label">Net</span><span class="kpi-value">TZS {{ number_format($totals['net'], 2) }}</span></div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        <section class="card card-pad">
            <h2 class="text-base mb-4">By month</h2>
            <div class="space-y-3">
                @forelse ($byMonth as $row)
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span>{{ $row->month }}</span>
                            <span>TZS {{ number_format((float) $row->net, 2) }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-inteki-600" style="width: {{ max(2, ((float) $row->net / $maxMonth) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No payroll runs in this period.</p>
                @endforelse
            </div>
        </section>

        <section class="card card-pad">
            <h2 class="text-base mb-4">By brand</h2>
            <div class="space-y-3">
                @forelse ($byBrand as $row)
                    <div class="flex justify-between text-sm">
                        <span>{{ $row->brand?->name ?? 'All brands' }}</span>
                        <span>TZS {{ number_format((float) $row->total, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No brand payroll data.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
