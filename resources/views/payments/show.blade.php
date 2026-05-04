@extends('layouts.app')

@section('title', $payment->number)

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('payments.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-mono">{{ $payment->number }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="badge bg-slate-100 text-slate-700">{{ $methods[$payment->method] ?? $payment->method }}</span>
                    · {{ $payment->payment_date?->format('M j, Y') }}
                    · {{ $payment->client?->name }}
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('payments.destroy', $payment) }}"
                  onsubmit="return confirm('Void this payment? The invoice balance will be restored and the receipt will be marked reversed.');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Void</button>
            </form>
        </div>
    </div>

    @if ($payment->status === 'pending_review')
        <div class="mb-4 px-4 py-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm flex items-center justify-between flex-wrap gap-3">
            <div>
                <strong>Pending review</strong> — submitted via {{ $payment->source }} · invoice balance has NOT been updated yet.
                @if ($payment->proof_path)
                    · <a href="{{ route('payments.proof', $payment) }}" target="_blank" class="text-amber-900 underline">View proof</a>
                @endif
            </div>
            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('payments.confirm', $payment) }}">
                    @csrf
                    <button type="submit" class="btn-primary !h-8">Confirm & post</button>
                </form>
                <form method="POST" action="{{ route('payments.reject', $payment) }}" class="flex items-center gap-2" onsubmit="return confirm('Reject this proof?');">
                    @csrf
                    <input type="text" name="rejection_reason" class="input !h-8 !w-44" placeholder="Reason" required>
                    <button type="submit" class="btn-secondary !h-8 text-red-700">Reject</button>
                </form>
            </div>
        </div>
    @elseif ($payment->status === 'rejected')
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <strong>Rejected.</strong> {{ $payment->rejection_reason }}
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Payment</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">Brand</dt><dd class="text-slate-800">{{ $payment->brand?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Method</dt><dd class="text-slate-800">{{ $methods[$payment->method] ?? $payment->method }}</dd></div>
                <div><dt class="text-slate-500">Reference</dt><dd class="text-slate-800 font-mono text-xs">{{ $payment->reference ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Amount</dt><dd class="text-emerald-700 font-semibold tabular-nums">TZS {{ number_format($payment->amount, 2) }}</dd></div>
                <div class="sm:col-span-2">
                    <dt class="text-slate-500">Invoice</dt>
                    <dd>
                        <a href="{{ route('invoices.show', $payment->invoice_id) }}" class="text-inteki-700 hover:underline font-mono text-sm">
                            {{ $payment->invoice?->number }}
                        </a>
                        @if ($payment->invoice)
                            <span class="text-xs text-slate-500">
                                · paid {{ number_format($payment->invoice->paid_total, 2) }}
                                · balance {{ number_format($payment->invoice->balance, 2) }}
                            </span>
                        @endif
                    </dd>
                </div>
                @if ($payment->notes)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Notes</dt><dd class="text-slate-800 whitespace-pre-wrap">{{ $payment->notes }}</dd></div>
                @endif
            </dl>
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Receipt</h2>
                @if ($payment->receipt)
                    @can('receipt.print')
                        <a href="{{ route('receipts.print', $payment->receipt) }}" target="_blank" rel="noopener" class="btn-primary w-full mb-3">Print receipt</a>
                    @endcan
                    <dl class="text-sm space-y-1">
                        <div class="flex justify-between"><dt class="text-slate-500">Number</dt><dd class="font-mono text-xs text-slate-800">{{ $payment->receipt->number }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Date</dt><dd>{{ $payment->receipt->receipt_date?->format('M j, Y') }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Status</dt>
                            <dd>
                                @if ($payment->receipt->status === 'issued')
                                    <span class="badge-paid">Issued</span>
                                @elseif ($payment->receipt->status === 'reversed')
                                    <span class="badge-rejected">Reversed</span>
                                @else
                                    <span class="badge-draft">{{ ucfirst($payment->receipt->status) }}</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex justify-between font-semibold pt-2 mt-1 border-t border-surface-border">
                            <dt>Amount</dt><dd class="tabular-nums">{{ number_format($payment->receipt->amount, 2) }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="text-sm text-slate-500">No receipt issued.</p>
                @endif
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-2">Audit</h2>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>Recorded {{ $payment->created_at?->diffForHumans() }}</li>
                    <li>Updated {{ $payment->updated_at?->diffForHumans() }}</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
