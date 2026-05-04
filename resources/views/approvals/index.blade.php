@extends('layouts.app')

@section('title', 'Approvals inbox')

@php
    $kindChip = [
        'expense' => 'bg-amber-50 text-amber-700',
        'payroll' => 'bg-violet-50 text-violet-700',
        'loan'    => 'bg-red-50 text-red-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Money-out approvals</h1>
            <p class="text-sm text-slate-500">Single queue across pending expenses, pending payroll runs, and due loan installments.</p>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Items</div><div class="text-lg font-semibold">{{ $kpis['total'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Expenses</div><div class="text-lg font-semibold text-amber-700">{{ $kpis['expense'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Payrolls</div><div class="text-lg font-semibold text-violet-700">{{ $kpis['payroll'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Loan installments</div><div class="text-lg font-semibold text-red-700">{{ $kpis['loan'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Total</div><div class="text-lg font-semibold">TZS {{ number_format($kpis['amount_sum']) }}</div></div>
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
            <label class="text-xs text-slate-500">Kind</label>
            <select name="kind" class="select">
                <option value="">All kinds</option>
                <option value="expense" @selected($filters['kind'] === 'expense')>Expenses only</option>
                <option value="payroll" @selected($filters['kind'] === 'payroll')>Payrolls only</option>
                <option value="loan"    @selected($filters['kind'] === 'loan')>Loan installments only</option>
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end">
            <button type="submit" class="btn-primary w-full">Filter</button>
        </div>
    </form>

    <form method="POST" action="{{ route('approvals.bulk') }}" onsubmit="return confirm('Approve all selected items? Loan installments are not affected (pay them via the loan page).');">
        @csrf
        <div class="card card-pad mb-3 flex items-center gap-3 flex-wrap">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" id="select-all">
                <span>Select all approvable</span>
            </label>
            <button type="submit" class="btn-primary !h-9">Approve selected</button>
            <span class="text-xs text-slate-500">Loan installments are read-only here — pay them through the loan page.</span>
        </div>

        <div class="hidden md:block table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-8"></th>
                        <th>Kind</th>
                        <th>Item</th>
                        <th>Brand</th>
                        <th class="text-right">Amount</th>
                        <th>Due</th>
                        <th>Age</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $i)
                        @php $overdue = ($i['age_days'] ?? 0) > 0; @endphp
                        <tr>
                            <td>
                                @if ($i['can_approve'])
                                    <input type="checkbox" name="keys[]" value="{{ $i['key'] }}" class="approve-cb">
                                @endif
                            </td>
                            <td><span class="badge {{ $kindChip[$i['kind']] ?? 'bg-slate-100 text-slate-700' }}">{{ $i['kind'] }}</span></td>
                            <td class="text-sm">
                                @if ($i['route'])
                                    <a href="{{ $i['route_id'] ? route($i['route'], $i['route_id']) : route($i['route']) }}" class="text-slate-800 hover:text-inteki-700">{{ $i['label'] }}</a>
                                @else
                                    <span class="text-slate-800">{{ $i['label'] }}</span>
                                @endif
                            </td>
                            <td>{{ $i['brand'] ?? '—' }}</td>
                            <td class="text-right tabular-nums font-medium">{{ $i['currency'] }} {{ number_format($i['amount']) }}</td>
                            <td class="text-xs text-slate-700 whitespace-nowrap">{{ $i['due_at'] ?? '—' }}</td>
                            <td class="text-xs">
                                @if ($overdue)
                                    <span class="text-red-700 font-medium">{{ $i['age_days'] }}d overdue</span>
                                @elseif (($i['age_days'] ?? 0) < 0)
                                    <span class="text-slate-500">{{ abs($i['age_days']) }}d ahead</span>
                                @else
                                    <span class="text-amber-700">today</span>
                                @endif
                            </td>
                            <td class="text-right text-sm">
                                @if ($i['kind'] === 'loan')
                                    <a href="{{ route('loans.show', $i['route_id']) }}" class="text-inteki-700 hover:underline">Pay</a>
                                @else
                                    <a href="{{ route($i['route'], $i['route_id']) }}" class="text-inteki-700 hover:underline">Open</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">Inbox is empty — nothing pending approval.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="md:hidden space-y-2">
            @forelse ($items as $i)
                @php $overdue = ($i['age_days'] ?? 0) > 0; @endphp
                <label class="card card-pad block">
                    <div class="flex items-start gap-2">
                        @if ($i['can_approve'])
                            <input type="checkbox" name="keys[]" value="{{ $i['key'] }}" class="approve-cb mt-1">
                        @endif
                        <div class="flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="badge {{ $kindChip[$i['kind']] ?? '' }} !text-xs">{{ $i['kind'] }}</span>
                                <span class="text-xs {{ $overdue ? 'text-red-700' : 'text-slate-500' }}">{{ $overdue ? $i['age_days'] . 'd overdue' : ($i['due_at'] ?? '—') }}</span>
                            </div>
                            <div class="text-sm text-slate-800 mt-1">{{ $i['label'] }}</div>
                            <div class="text-sm font-medium tabular-nums">{{ $i['currency'] }} {{ number_format($i['amount']) }}</div>
                        </div>
                    </div>
                </label>
            @empty
                <div class="card card-pad text-center text-slate-500 text-sm">Inbox is empty.</div>
            @endforelse
        </div>
    </form>

    <script>
        document.getElementById('select-all')?.addEventListener('change', (e) => {
            document.querySelectorAll('.approve-cb').forEach(c => c.checked = e.target.checked);
        });
    </script>
@endsection
