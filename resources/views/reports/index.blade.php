@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-semibold">Reports</h1>
        <p class="text-sm text-slate-500">Business performance from {{ $from }} to {{ $to }}.</p>
    </div>

    @include('reports._shell')
    @include('reports._date_filter', ['from' => $from, 'to' => $to])

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="kpi">
            <span class="kpi-label">Invoiced</span>
            <span class="kpi-value">TZS {{ number_format($totals['invoiced'], 2) }}</span>
        </div>
        <div class="kpi">
            <span class="kpi-label">Paid</span>
            <span class="kpi-value">TZS {{ number_format($totals['paid'], 2) }}</span>
        </div>
        <div class="kpi">
            <span class="kpi-label">Expenses</span>
            <span class="kpi-value">TZS {{ number_format($totals['expenses'], 2) }}</span>
        </div>
        <div class="kpi">
            <span class="kpi-label">Gross profit</span>
            <span class="kpi-value">TZS {{ number_format($totals['gross_profit'], 2) }}</span>
        </div>
    </div>
@endsection
