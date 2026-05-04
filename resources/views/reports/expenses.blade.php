@extends('layouts.app')

@section('title', 'Expense Report')

@section('content')
    <div class="mb-5 flex items-end justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Expense Report</h1>
            <p class="text-sm text-slate-500">Spend by brand, category group, and status.</p>
        </div>
        @can('report.export')
            <a href="{{ route('reports.expenses.export', request()->query()) }}" class="btn-secondary">Export CSV</a>
        @endcan
    </div>

    @include('reports._shell')
    @include('reports._date_filter', ['from' => $from, 'to' => $to])

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
        <section class="card card-pad">
            <h2 class="text-base mb-4">By brand</h2>
            <div class="space-y-3">
                @forelse ($byBrand as $row)
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span>{{ $row->brand?->name ?? 'No brand' }}</span>
                            <span>TZS {{ number_format((float) $row->total, 2) }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full" style="width: {{ max(2, ((float) $row->total / $maxBrand) * 100) }}%; background-color: {{ $row->brand?->color ?? '#1a3fe6' }}"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No expenses in this period.</p>
                @endforelse
            </div>
        </section>

        <section class="card card-pad">
            <h2 class="text-base mb-4">By category group</h2>
            <div class="space-y-3">
                @forelse ($byCategoryGroup as $row)
                    <div class="flex justify-between text-sm">
                        <span>{{ ucfirst(str_replace('_', ' ', $row->cat_group)) }}</span>
                        <span>TZS {{ number_format((float) $row->total, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No category data.</p>
                @endforelse
            </div>
        </section>

        <section class="card card-pad">
            <h2 class="text-base mb-4">By status</h2>
            <div class="space-y-3">
                @forelse ($byStatus as $row)
                    <div class="flex justify-between text-sm">
                        <span>{{ ucfirst(str_replace('_', ' ', $row->status)) }}</span>
                        <span>{{ $row->cnt }} / TZS {{ number_format((float) $row->total, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No status data.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
