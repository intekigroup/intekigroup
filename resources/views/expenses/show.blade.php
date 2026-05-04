@extends('layouts.app')

@section('title', $expense->number)

@php
    $statusBadge = [
        'draft'            => 'badge-draft',
        'pending_approval' => 'badge-pending',
        'approved'         => 'badge-approved',
        'partial'          => 'badge-partial',
        'paid'             => 'badge-paid',
        'rejected'         => 'badge bg-red-100 text-red-700',
        'cancelled'        => 'badge-rejected',
        'reversed'         => 'badge bg-stone-100 text-stone-700',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('expenses.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-mono">{{ $expense->number }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="{{ $statusBadge[$expense->status] ?? 'badge-draft' }}">{{ $statuses[$expense->status] ?? $expense->status }}</span>
                    · <span class="badge bg-slate-100 text-slate-700">{{ $types[$expense->expense_type] ?? $expense->expense_type }}</span>
                    · {{ $expense->brand?->name }}
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('expenses.edit', $expense) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('expenses.destroy', $expense) }}"
                  onsubmit="return confirm('Archive this expense?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Expense detail</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div class="sm:col-span-2"><dt class="text-slate-500">Description</dt><dd class="text-slate-800">{{ $expense->description }}</dd></div>
                <div><dt class="text-slate-500">Date</dt><dd>{{ $expense->expense_date?->format('M j, Y') }}</dd></div>
                <div><dt class="text-slate-500">Currency</dt><dd>{{ $expense->currency }}</dd></div>
                <div><dt class="text-slate-500">Category</dt><dd>{{ $expense->category?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Supplier</dt><dd>{{ $expense->supplier?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Staff</dt><dd>{{ $expense->staff?->full_name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Tax</dt><dd>{{ number_format($expense->tax_amount, 2) }} {{ $expense->tax_included ? '(included)' : '(excluded)' }}</dd></div>
                <div><dt class="text-slate-500">Requested by</dt><dd>{{ $expense->requestedBy?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Approved by</dt><dd>{{ $expense->approvedBy?->name ?? '—' }} {{ $expense->approved_at ? '· ' . $expense->approved_at->format('M j, H:i') : '' }}</dd></div>
                @if ($expense->rejection_reason)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Rejection reason</dt><dd class="text-red-700 whitespace-pre-wrap">{{ $expense->rejection_reason }}</dd></div>
                @endif
                @if ($expense->notes)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Notes</dt><dd class="whitespace-pre-wrap">{{ $expense->notes }}</dd></div>
                @endif
            </dl>

            @if ($expense->allocations->count())
                <div>
                    <h3 class="text-sm font-semibold text-slate-700 mt-2 mb-2">Brand allocations</h3>
                    <div class="overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr><th>Brand</th><th class="text-right">Amount</th><th class="text-right">%</th><th>Notes</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($expense->allocations as $a)
                                    @php $b = $allocationBrands[$a->allocatable_id] ?? null; @endphp
                                    <tr>
                                        <td>
                                            @if ($b)
                                                <span class="badge bg-slate-50 text-slate-700">
                                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $b->color }}"></span>
                                                    {{ $b->name }}
                                                </span>
                                            @else
                                                <span class="text-slate-500">Unknown</span>
                                            @endif
                                        </td>
                                        <td class="text-right tabular-nums">{{ number_format($a->amount, 2) }}</td>
                                        <td class="text-right tabular-nums">{{ rtrim(rtrim(number_format($a->percentage, 2), '0'), '.') }}%</td>
                                        <td class="text-sm text-slate-600">{{ $a->notes ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Money</h2>
                <dl class="text-sm space-y-1">
                    <div class="flex justify-between"><dt class="text-slate-500">Amount</dt><dd class="tabular-nums">{{ number_format($expense->amount, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Paid</dt><dd class="tabular-nums text-emerald-700">{{ number_format($expense->paid_amount, 2) }}</dd></div>
                    <div class="flex justify-between font-semibold pt-2 mt-1 border-t border-surface-border">
                        <dt>Balance</dt><dd class="tabular-nums {{ $expense->balance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ number_format($expense->balance, 2) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="card card-pad space-y-2">
                <h2 class="text-base font-semibold">Workflow</h2>
                @if (in_array($expense->status, ['draft','pending_approval']))
                    <form method="POST" action="{{ route('expenses.approve', $expense) }}">
                        @csrf
                        <button type="submit" class="btn-primary w-full">Approve</button>
                    </form>
                    <form method="POST" action="{{ route('expenses.reject', $expense) }}" class="space-y-2">
                        @csrf
                        <input type="text" name="rejection_reason" placeholder="Reason for rejection" class="input" required>
                        <button type="submit" class="btn-danger w-full">Reject</button>
                    </form>
                @endif

                @if (in_array($expense->status, ['approved','partial','draft','pending_approval']))
                    <form method="POST" action="{{ route('expenses.markPaid', $expense) }}" class="space-y-2 pt-2 border-t border-surface-border">
                        @csrf
                        <div class="text-xs text-slate-500">Mark as paid</div>
                        <input type="date" name="payment_date" value="{{ now()->toDateString() }}" class="input" required>
                        <select name="payment_method" class="select" required>
                            <option value="cash">Cash</option>
                            <option value="nmb">NMB</option>
                            <option value="crdb">CRDB</option>
                            <option value="nbc">NBC</option>
                            <option value="mpesa">M-Pesa</option>
                            <option value="airtel">Airtel</option>
                            <option value="halopesa">HaloPesa</option>
                            <option value="yas">Yas</option>
                            <option value="selcom">Selcom</option>
                            <option value="transfer">Bank transfer</option>
                            <option value="cheque">Cheque</option>
                        </select>
                        <input type="text" name="payment_reference" placeholder="Reference (optional)" class="input">
                        <input type="text" name="paid_from_account" placeholder="Account / wallet (optional)" class="input">
                        <button type="submit" class="btn-secondary w-full">Mark paid</button>
                    </form>
                @endif

                @if ($expense->status === 'paid')
                    <div class="text-sm text-slate-700 pt-2 border-t border-surface-border">
                        <div>Paid {{ $expense->payment_date?->format('M j, Y') }} · {{ ucfirst($expense->payment_method ?? '') }}</div>
                        @if ($expense->payment_reference) <div class="text-xs text-slate-500 font-mono">{{ $expense->payment_reference }}</div> @endif
                        @if ($expense->paid_from_account) <div class="text-xs text-slate-500">From: {{ $expense->paid_from_account }}</div> @endif
                        @if ($expense->paidBy) <div class="text-xs text-slate-500">By: {{ $expense->paidBy->name }}</div> @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
