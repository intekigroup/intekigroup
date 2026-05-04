@extends('layouts.app')

@section('title', 'AR Aging')

@section('content')
    <div class="mb-5 flex items-end justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-semibold">AR Aging</h1>
            <p class="text-sm text-slate-500">Outstanding receivables grouped by due age.</p>
        </div>
        @can('report.export')
            <a href="{{ route('reports.ar.export') }}" class="btn-secondary">Export CSV</a>
        @endcan
    </div>

    @include('reports._shell')

    <div class="grid grid-cols-1 sm:grid-cols-5 gap-4 mb-5">
        @foreach ($buckets as $key => $bucket)
            <div class="kpi">
                <span class="kpi-label">{{ $bucket['label'] }}</span>
                <span class="kpi-value">TZS {{ number_format($bucketTotals[$key], 2) }}</span>
            </div>
        @endforeach
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Client</th>
                    <th>Due date</th>
                    <th>Age</th>
                    <th>Balance</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="font-mono">{{ $row['invoice']->number }}</td>
                        <td>{{ $row['invoice']->client?->name ?? 'Unknown client' }}</td>
                        <td>{{ optional($row['invoice']->due_date)->format('Y-m-d') }}</td>
                        <td>{{ $row['days_overdue'] }} days</td>
                        <td>TZS {{ number_format((float) $row['invoice']->balance, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-slate-500">No outstanding receivables.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
