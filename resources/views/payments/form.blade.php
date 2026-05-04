@extends('layouts.app')

@section('title', 'Record payment')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">Record payment</h1>
            <p class="text-sm text-slate-500">A receipt is auto-issued and the invoice balance updates immediately.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <div class="font-medium mb-1">Please fix the following:</div>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('payments.store') }}" class="space-y-5">
        @csrf

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Invoice</h2>
            <div>
                <label class="text-sm text-slate-600">Invoice *</label>
                <select name="invoice_id" class="select" required id="invoice-select">
                    <option value="">— Select an unpaid invoice —</option>
                    @foreach ($unpaidInvoices as $inv)
                        <option
                            value="{{ $inv->id }}"
                            data-balance="{{ $inv->balance }}"
                            @selected(old('invoice_id', $payment->invoice_id) == $inv->id)>
                            {{ $inv->number }} · {{ $inv->client?->name ?? '—' }} · bal {{ number_format($inv->balance, 2) }}
                        </option>
                    @endforeach
                </select>
                <p class="text-xs text-slate-500 mt-1">Only invoices with an outstanding balance are listed.</p>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Payment</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Date *</label>
                    <input type="date" name="payment_date" value="{{ old('payment_date', optional($payment->payment_date)->format('Y-m-d') ?: $payment->payment_date) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Method *</label>
                    <select name="method" class="select" required>
                        @foreach ($methods as $val => $label)
                            <option value="{{ $val }}" @selected(old('method', $payment->method ?: 'cash') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Amount *</label>
                    <input type="number" min="0.01" step="0.01" name="amount" value="{{ old('amount', $payment->amount) }}" class="input" required id="amount-input">
                    <p class="text-xs text-slate-500 mt-1" id="balance-hint"></p>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Reference</label>
                    <input type="text" name="reference" value="{{ old('reference', $payment->reference) }}" class="input" placeholder="Bank ref / M-Pesa ref / cheque no.">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Notes</label>
                    <textarea name="notes" class="input textarea" rows="2">{{ old('notes', $payment->notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('payments.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Record & issue receipt</button>
        </div>
    </form>

    <script>
        (function () {
            const sel    = document.getElementById('invoice-select');
            const amount = document.getElementById('amount-input');
            const hint   = document.getElementById('balance-hint');

            function syncHint() {
                const opt = sel.options[sel.selectedIndex];
                const bal = parseFloat(opt?.dataset?.balance ?? '');
                if (!isNaN(bal)) {
                    hint.textContent = `Outstanding balance: ${bal.toLocaleString('en-US', { minimumFractionDigits: 2 })}`;
                    if (!amount.value || parseFloat(amount.value) === 0) amount.value = bal.toFixed(2);
                } else {
                    hint.textContent = '';
                }
            }
            sel.addEventListener('change', syncHint);
            syncHint();
        })();
    </script>
@endsection
