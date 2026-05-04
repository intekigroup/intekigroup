@extends('layouts.app')

@section('title', 'Sales Report')

@section('content')
    <div class="mb-5 flex items-end justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Sales Report</h1>
            <p class="text-sm text-slate-500">Revenue, collections, and outstanding balances.</p>
        </div>
        @can('report.export')
            <a href="{{ route('reports.sales.export', request()->query()) }}" class="btn-secondary">Export CSV</a>
        @endcan
    </div>

    @include('reports._shell')
    @include('reports._date_filter', ['from' => $from, 'to' => $to])

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        <div class="kpi"><span class="kpi-label">Invoiced</span><span class="kpi-value">TZS {{ number_format($totals['invoiced'], 2) }}</span></div>
        <div class="kpi"><span class="kpi-label">Paid</span><span class="kpi-value">TZS {{ number_format($totals['paid'], 2) }}</span></div>
        <div class="kpi"><span class="kpi-label">Outstanding</span><span class="kpi-value">TZS {{ number_format($totals['outstanding'], 2) }}</span></div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        <section class="card card-pad">
            <h2 class="text-base mb-4">By brand</h2>
            <div class="space-y-3">
                @foreach ($brands as $brand)
                    @php $row = $brandRevenue->get($brand->id); $invoiced = (float) ($row?->invoiced ?? 0); @endphp
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span>{{ $brand->name }}</span>
                            <span>TZS {{ number_format($invoiced, 2) }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full" style="width: {{ max(2, ($invoiced / max(1, $totals['invoiced'])) * 100) }}%; background-color: {{ $brand->color }}"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card card-pad">
            <h2 class="text-base mb-4">Top clients</h2>
            <div class="space-y-3">
                @forelse ($topClients as $client)
                    <div class="flex items-center justify-between gap-4 text-sm">
                        <span>{{ $client->client?->name ?? 'Unknown client' }}</span>
                        <span class="font-medium">TZS {{ number_format((float) $client->revenue, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No invoice data in this period.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
