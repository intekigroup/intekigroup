@extends('portal.layout')
@section('title', 'Your invoices')

@php
    $statusBadge = [
        'draft'   => 'badge-draft',
        'sent'    => 'badge bg-blue-100 text-blue-700',
        'partial' => 'badge-partial',
        'paid'    => 'badge-paid',
        'overdue' => 'badge-overdue',
    ];
@endphp

@section('content')
    <div class="mb-5">
        <h1 class="text-xl sm:text-2xl">Hello, {{ $client->name }}</h1>
        <p class="text-sm text-slate-500">Here are your invoices and balances.</p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
        <div class="card card-pad"><div class="text-xs text-slate-500">Open invoices</div><div class="text-lg font-semibold">{{ $totals['open_count'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Outstanding</div><div class="text-lg font-semibold">TZS {{ number_format($totals['open_amount']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Overdue</div><div class="text-lg font-semibold text-red-700">TZS {{ number_format($totals['overdue']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Paid all-time</div><div class="text-lg font-semibold text-emerald-700">TZS {{ number_format($totals['paid_total']) }}</div></div>
    </div>

    <div class="card card-pad">
        <h2 class="text-base font-semibold mb-3">Invoices</h2>
        @if ($invoices->isEmpty())
            <p class="text-sm text-slate-500">No invoices yet.</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Number</th><th>Date</th><th>Brand</th>
                            <th class="text-right">Total</th>
                            <th class="text-right">Balance</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $i)
                            <tr>
                                <td class="font-mono text-xs">{{ $i->number }}</td>
                                <td class="text-xs whitespace-nowrap">{{ $i->invoice_date?->format('d M Y') }}</td>
                                <td>
                                    <span class="badge bg-slate-50 text-slate-700">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $i->brand?->color ?? '#94a3b8' }}"></span>
                                        {{ $i->brand?->name }}
                                    </span>
                                </td>
                                <td class="text-right tabular-nums">{{ number_format((float) $i->grand_total) }}</td>
                                <td class="text-right tabular-nums {{ $i->balance > 0 ? 'text-amber-700 font-semibold' : 'text-emerald-700' }}">{{ number_format((float) $i->balance) }}</td>
                                <td><span class="{{ $statusBadge[$i->status] ?? 'badge-draft' }}">{{ ucfirst($i->status) }}</span></td>
                                <td class="text-right">
                                    <a href="{{ route('portal.invoice', $i) }}" class="text-sm text-inteki-700 hover:underline">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
