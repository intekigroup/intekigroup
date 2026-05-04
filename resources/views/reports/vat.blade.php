@extends('layouts.app')

@section('title', 'VAT Report')

@section('content')
    <div class="mb-5 flex items-end justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-semibold">VAT Report</h1>
            <p class="text-sm text-slate-500">Output VAT (sales) minus input VAT (purchases) per brand. For TRA monthly returns.</p>
        </div>
        @can('report.export')
            <a href="{{ route('reports.vat.export', request()->query()) }}" class="btn-secondary">Export CSV</a>
        @endcan
    </div>

    @include('reports._shell')
    @include('reports._date_filter', ['from' => $from, 'to' => $to])

    @php
        $netTotal = $data['totals']['net'];
        $netLabel = $netTotal >= 0 ? 'Net VAT payable to TRA' : 'Net VAT credit (refundable)';
        $netClass = $netTotal >= 0 ? 'text-rose-700' : 'text-emerald-700';
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        <div class="kpi"><span class="kpi-label">Output VAT (sales)</span><span class="kpi-value">TZS {{ number_format($data['totals']['output_vat'], 2) }}</span></div>
        <div class="kpi"><span class="kpi-label">Input VAT (purchases)</span><span class="kpi-value">TZS {{ number_format($data['totals']['input_vat'], 2) }}</span></div>
        <div class="kpi"><span class="kpi-label">{{ $netLabel }}</span><span class="kpi-value {{ $netClass }}">TZS {{ number_format(abs($netTotal), 2) }}</span></div>
    </div>

    <div class="card overflow-hidden mb-6">
        <div class="px-5 py-3 border-b border-surface-border bg-slate-50">
            <h2 class="text-sm font-semibold text-slate-800">By brand</h2>
        </div>
        @if (empty($data['rows']))
            <div class="px-5 py-10 text-center text-sm text-slate-500">No VAT activity in this period.</div>
        @else
            <table class="w-full text-sm">
                <thead class="text-xs uppercase text-slate-500 border-b border-surface-border">
                    <tr>
                        <th class="text-left px-5 py-2">Brand · VRN</th>
                        <th class="text-right px-3 py-2">Invoices</th>
                        <th class="text-right px-3 py-2">Net sales</th>
                        <th class="text-right px-3 py-2">Output VAT</th>
                        <th class="text-right px-3 py-2">Expenses</th>
                        <th class="text-right px-3 py-2">Input VAT</th>
                        <th class="text-right px-5 py-2">Net VAT</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-border">
                    @foreach ($data['rows'] as $r)
                        <tr>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full" style="background-color:{{ $r['brand']->color ?? '#475569' }}"></span>
                                    <div>
                                        <div class="font-medium text-slate-800">{{ $r['brand']->name }}</div>
                                        <div class="text-xs text-slate-500 font-mono">VRN: {{ $r['brand']->vrn ?: '—' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-right px-3 py-3">{{ $r['invoice_count'] }}</td>
                            <td class="text-right px-3 py-3 font-mono">{{ number_format($r['net_sales'], 0) }}</td>
                            <td class="text-right px-3 py-3 font-mono">{{ number_format($r['output_vat'], 0) }}</td>
                            <td class="text-right px-3 py-3">{{ $r['expense_count'] }}</td>
                            <td class="text-right px-3 py-3 font-mono">{{ number_format($r['input_vat'], 0) }}</td>
                            <td class="text-right px-5 py-3 font-mono font-semibold {{ $r['net_payable'] >= 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ number_format($r['net_payable'], 0) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 border-t-2 border-slate-300">
                    <tr class="font-semibold text-sm">
                        <td class="px-5 py-3">Total</td>
                        <td class="text-right px-3 py-3">{{ $data['totals']['invoice_count'] }}</td>
                        <td class="text-right px-3 py-3 font-mono">—</td>
                        <td class="text-right px-3 py-3 font-mono">{{ number_format($data['totals']['output_vat'], 0) }}</td>
                        <td class="text-right px-3 py-3">{{ $data['totals']['expense_count'] }}</td>
                        <td class="text-right px-3 py-3 font-mono">{{ number_format($data['totals']['input_vat'], 0) }}</td>
                        <td class="text-right px-5 py-3 font-mono {{ $data['totals']['net'] >= 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ number_format($data['totals']['net'], 0) }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif
    </div>

    @if ($data['monthly']->isNotEmpty())
        <div class="card card-pad">
            <h2 class="text-sm font-semibold text-slate-800 mb-3">Output VAT by month</h2>
            @php $maxMonth = max(1.0, (float) $data['monthly']->max('output_vat')); @endphp
            <div class="space-y-2">
                @foreach ($data['monthly'] as $m)
                    <div>
                        <div class="flex justify-between text-xs mb-1"><span class="text-slate-500">{{ $m->month }}</span><span class="font-mono">TZS {{ number_format((float) $m->output_vat, 0) }}</span></div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-inteki-600" style="width: {{ max(2, ((float) $m->output_vat / $maxMonth) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
