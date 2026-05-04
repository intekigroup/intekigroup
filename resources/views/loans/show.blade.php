@extends('layouts.app')

@section('title', 'Loan ' . $loan->number)

@php
    $statusChip = [
        'active'       => 'bg-sky-50 text-sky-700',
        'settled'      => 'bg-emerald-50 text-emerald-700',
        'written_off'  => 'bg-stone-100 text-stone-700',
        'restructured' => 'bg-amber-50 text-amber-700',
    ];
    $schedChip = [
        'pending' => 'bg-slate-100 text-slate-700',
        'partial' => 'bg-sky-50 text-sky-700',
        'paid'    => 'bg-emerald-50 text-emerald-700',
        'overdue' => 'bg-red-50 text-red-700',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('loans.index') }}" class="ico-btn mt-1"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
            <div>
                <h1 class="text-xl sm:text-2xl">Loan {{ $loan->number }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="badge {{ $statusChip[$loan->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $statuses[$loan->status] ?? $loan->status }}</span>
                    · <strong>{{ $loan->lender_name }}</strong>
                    · {{ $methods[$loan->interest_method] ?? $loan->interest_method }}
                    · {{ rtrim(rtrim(number_format((float) $loan->interest_rate, 4), '0'), '.') }}% p.a.
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @if (! $loan->repayments->count() && $loan->status === 'active')
                <a href="{{ route('loans.edit', $loan) }}" class="btn-secondary">Edit</a>
                <form method="POST" action="{{ route('loans.destroy', $loan) }}" onsubmit="return confirm('Delete this loan?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-danger">Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Principal</div><div class="text-lg font-semibold tabular-nums">{{ number_format((float) $loan->principal) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Total interest</div><div class="text-lg font-semibold tabular-nums">{{ number_format((float) $loan->total_interest) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Total repayable</div><div class="text-lg font-semibold tabular-nums">{{ number_format((float) $loan->total_repayable) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Paid</div><div class="text-lg font-semibold tabular-nums text-emerald-700">{{ number_format((float) $loan->paid_total) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Balance</div><div class="text-lg font-semibold tabular-nums {{ $loan->balance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ number_format((float) $loan->balance) }}</div></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            <div class="card card-pad">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-base font-semibold">Repayment schedule</h2>
                    @if ($next)
                        <span class="text-xs text-slate-500">Next: <strong>#{{ $next->installment_no }}</strong> due {{ $next->due_date->format('d M Y') }} · {{ number_format((float) $next->total_due - (float) $next->paid_amount) }}</span>
                    @endif
                </div>
                <div class="table-wrap">
                    <table class="data-table text-xs">
                        <thead>
                            <tr><th>#</th><th>Due</th><th class="text-right">Principal</th><th class="text-right">Interest</th><th class="text-right">Total</th><th class="text-right">Paid</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($loan->schedules as $s)
                                @php $remaining = max(0, (float) $s->total_due - (float) $s->paid_amount); @endphp
                                <tr>
                                    <td>{{ $s->installment_no }}</td>
                                    <td class="whitespace-nowrap">{{ $s->due_date->format('d M Y') }}</td>
                                    <td class="text-right tabular-nums">{{ number_format((float) $s->principal_due) }}</td>
                                    <td class="text-right tabular-nums">{{ number_format((float) $s->interest_due) }}</td>
                                    <td class="text-right tabular-nums font-medium">{{ number_format((float) $s->total_due) }}</td>
                                    <td class="text-right tabular-nums {{ $remaining > 0 && $s->due_date->lt(now()) ? 'text-red-700' : '' }}">{{ number_format((float) $s->paid_amount) }}</td>
                                    <td>
                                        @if ($s->status === 'paid')          <span class="badge {{ $schedChip['paid'] }}">Paid</span>
                                        @elseif ($s->status === 'partial')   <span class="badge {{ $schedChip['partial'] }}">Partial</span>
                                        @elseif ($s->due_date->lt(now()) && $remaining > 0) <span class="badge {{ $schedChip['overdue'] }}">Overdue</span>
                                        @else                                <span class="badge {{ $schedChip['pending'] }}">Pending</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Repayments</h2>
                @if ($loan->repayments->isEmpty())
                    <p class="text-sm text-slate-500">No repayments recorded yet.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table text-xs">
                            <thead><tr><th>Number</th><th>Date</th><th class="text-right">Amount</th><th class="text-right">Principal</th><th class="text-right">Interest</th><th>Method</th><th>Expense</th></tr></thead>
                            <tbody>
                                @foreach ($loan->repayments as $r)
                                    <tr>
                                        <td class="font-mono">{{ $r->number }}</td>
                                        <td class="whitespace-nowrap">{{ $r->payment_date->format('d M Y') }}</td>
                                        <td class="text-right tabular-nums font-medium">{{ number_format((float) $r->amount) }}</td>
                                        <td class="text-right tabular-nums">{{ number_format((float) $r->principal_paid) }}</td>
                                        <td class="text-right tabular-nums">{{ number_format((float) $r->interest_paid) }}</td>
                                        <td class="text-slate-700">{{ ucfirst($r->method) }}@if ($r->reference) · <span class="font-mono">{{ $r->reference }}</span>@endif</td>
                                        <td>
                                            @if ($r->expense)
                                                <a href="{{ route('expenses.show', $r->expense_id) }}" class="text-inteki-700 hover:underline font-mono text-xs">{{ $r->expense->number }}</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <aside class="space-y-4">
            @if ($loan->status === 'active')
                @can('loan.pay')
                    <div class="card card-pad space-y-2">
                        <h2 class="text-base font-semibold">Record repayment</h2>
                        @if ($next)
                            <p class="text-xs text-slate-500">Suggested: TZS {{ number_format((float) $next->total_due - (float) $next->paid_amount) }} for installment #{{ $next->installment_no }} ({{ $next->due_date->format('d M Y') }}).</p>
                        @endif
                        <form method="POST" action="{{ route('loans.repay', $loan) }}" class="space-y-2">
                            @csrf
                            <input type="number" step="0.01" min="0.01" name="amount" class="input font-mono" placeholder="Amount" value="{{ $next ? max(0, (float) $next->total_due - (float) $next->paid_amount) : '' }}" required>
                            <select name="method" class="select" required>
                                <option value="transfer">Bank transfer</option>
                                <option value="cash">Cash</option>
                                <option value="cheque">Cheque</option>
                                <option value="mpesa">M-Pesa</option>
                                <option value="airtel">Airtel Money</option>
                                <option value="other">Other</option>
                            </select>
                            <input type="text" name="reference" class="input font-mono" placeholder="Bank ref / receipt no.">
                            <input type="date" name="payment_date" class="input" value="{{ now()->toDateString() }}">
                            <textarea name="notes" rows="2" class="input textarea" placeholder="Notes (optional)"></textarea>
                            <label class="flex items-start gap-2 text-xs text-slate-600">
                                <input type="checkbox" name="confirm_overpay" value="1" class="mt-0.5">
                                <span>Apply overpayment to next installment (only required if amount exceeds the next installment).</span>
                            </label>
                            <button type="submit" class="btn-primary w-full">Pay & post expense</button>
                        </form>
                    </div>
                @endcan

                @can('loan.delete')
                    <div class="card card-pad space-y-2">
                        <h2 class="text-base font-semibold">Write off</h2>
                        <form method="POST" action="{{ route('loans.writeOff', $loan) }}" onsubmit="return confirm('Mark this loan as written off?');">
                            @csrf
                            <input type="text" name="reason" class="input" placeholder="Reason *" required>
                            <button type="submit" class="btn-secondary w-full text-red-700 mt-2">Write off</button>
                        </form>
                    </div>
                @endcan
            @endif

            <div class="card card-pad text-sm space-y-2">
                <div class="flex justify-between"><span class="text-slate-500">Brand</span><span>{{ $loan->brand?->name ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Linked supplier</span><span>{{ $loan->lenderSupplier?->name ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Disbursed</span><span>{{ $loan->start_date?->format('d M Y') }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">First repayment</span><span>{{ $loan->first_repayment_date?->format('d M Y') }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Tenor</span><span>{{ $loan->tenor_months }} months</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Recorded by</span><span>{{ $loan->createdBy?->name ?? '—' }}</span></div>
            </div>
        </aside>
    </div>
@endsection
