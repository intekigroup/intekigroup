@extends('layouts.app')

@section('title', 'Loans')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Loans (borrowed)</h1>
            <p class="text-sm text-slate-500">{{ $loans->total() }} facilities · track lender, schedule, repayments</p>
        </div>
        @can('loan.create')
            <a href="{{ route('loans.create') }}" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                Record loan
            </a>
        @endcan
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Active loans</div><div class="text-lg font-semibold">{{ $kpis['active'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Outstanding</div><div class="text-lg font-semibold">TZS {{ number_format($kpis['outstanding']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Due in 30 days</div><div class="text-lg font-semibold text-amber-700">TZS {{ number_format((float) $kpis['due_30d']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Overdue installments</div><div class="text-lg font-semibold text-red-700">{{ $kpis['overdue'] }}</div></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Brand</label>
            <select name="brand_id" class="select">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brandId'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">All</option>
                @foreach ($statuses as $k => $v)
                    <option value="{{ $k }}" @selected($filters['status'] === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th><th>Lender</th><th>Brand</th>
                    <th class="text-right">Principal</th>
                    <th class="text-right">Repayable</th>
                    <th class="text-right">Paid</th>
                    <th class="text-right">Balance</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($loans as $l)
                    <tr>
                        <td class="font-mono text-xs">
                            <a href="{{ route('loans.show', $l) }}" class="text-inteki-700 hover:underline">{{ $l->number }}</a>
                        </td>
                        <td>
                            <div class="font-medium text-slate-800">{{ $l->lender_name }}</div>
                            @if ($l->purpose) <div class="text-xs text-slate-500">{{ $l->purpose }}</div> @endif
                        </td>
                        <td>
                            @if ($l->brand)
                                <span class="badge bg-slate-50 text-slate-700">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $l->brand->color }}"></span>
                                    {{ $l->brand->name }}
                                </span>
                            @else <span class="text-slate-400">—</span> @endif
                        </td>
                        <td class="text-right tabular-nums">{{ number_format((float) $l->principal) }}</td>
                        <td class="text-right tabular-nums">{{ number_format((float) $l->total_repayable) }}</td>
                        <td class="text-right tabular-nums text-emerald-700">{{ number_format((float) $l->paid_total) }}</td>
                        <td class="text-right tabular-nums {{ $l->balance > 0 ? 'text-amber-700 font-semibold' : '' }}">{{ number_format((float) $l->balance) }}</td>
                        <td>
                            @if ($l->status === 'active')      <span class="badge bg-sky-50 text-sky-700">Active</span>
                            @elseif ($l->status === 'settled') <span class="badge bg-emerald-50 text-emerald-700">Settled</span>
                            @elseif ($l->status === 'written_off') <span class="badge bg-stone-100 text-stone-700">Written off</span>
                            @else                              <span class="badge bg-slate-100 text-slate-600">{{ $statuses[$l->status] ?? $l->status }}</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ route('loans.show', $l) }}" class="text-sm text-inteki-700 hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center text-slate-500 text-sm">No loans recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($loans as $l)
            <a href="{{ route('loans.show', $l) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $l->lender_name }}</div>
                    <span class="badge bg-slate-50 text-slate-700 !text-xs">{{ $statuses[$l->status] ?? $l->status }}</span>
                </div>
                <div class="text-sm tabular-nums">Bal {{ number_format((float) $l->balance) }} / {{ number_format((float) $l->total_repayable) }}</div>
                <div class="text-xs text-slate-500">{{ $l->number }}</div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No loans recorded yet.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $loans->links() }}</div>
@endsection
