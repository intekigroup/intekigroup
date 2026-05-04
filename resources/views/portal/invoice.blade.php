@extends('portal.layout')
@section('title', $invoice->number)

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url('/portal/dashboard') }}" class="ico-btn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl font-mono">{{ $invoice->number }}</h1>
            <div class="text-sm text-slate-500">
                {{ ucfirst($invoice->invoice_type) }} · {{ $invoice->brand?->name }} · issued {{ $invoice->invoice_date?->format('d M Y') }}
            </div>
        </div>
        <a href="{{ route('invoices.print', $invoice) }}" target="_blank" rel="noopener" class="btn-secondary">Print / PDF</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Total</div><div class="text-lg font-semibold">{{ $invoice->currency }} {{ number_format((float) $invoice->grand_total, 2) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Paid</div><div class="text-lg font-semibold text-emerald-700">{{ $invoice->currency }} {{ number_format((float) $invoice->paid_total, 2) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Balance</div><div class="text-lg font-semibold {{ $invoice->balance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ $invoice->currency }} {{ number_format((float) $invoice->balance, 2) }}</div></div>
    </div>

    <div class="card card-pad mb-4">
        <h2 class="text-base font-semibold mb-3">Items</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Item</th><th>Unit</th><th class="text-right">Qty</th><th class="text-right">Price</th><th class="text-right">Line total</th></tr></thead>
                <tbody>
                    @foreach ($invoice->items as $it)
                        <tr>
                            <td>
                                <div class="font-medium text-slate-800">{{ $it->name }}</div>
                                @if ($it->description) <div class="text-xs text-slate-500">{{ $it->description }}</div> @endif
                            </td>
                            <td class="text-slate-600">{{ $it->unit }}</td>
                            <td class="text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $it->quantity, 2), '0'), '.') }}</td>
                            <td class="text-right tabular-nums">{{ number_format((float) $it->unit_price, 2) }}</td>
                            <td class="text-right tabular-nums font-medium">{{ number_format((float) $it->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($invoice->payment_instructions)
        <div class="card card-pad mb-4">
            <h2 class="text-base font-semibold mb-2">How to pay</h2>
            <p class="text-sm whitespace-pre-wrap text-slate-700">{{ $invoice->payment_instructions }}</p>
        </div>
    @endif

    @if ($invoice->balance > 0)
        <div class="card card-pad mb-4">
            <h2 class="text-base font-semibold mb-2">Send proof of payment</h2>
            <p class="text-xs text-slate-500 mb-3">Upload a screenshot or PDF of your bank/M-Pesa confirmation. Our team will verify it and update this invoice.</p>
            <form method="POST" action="{{ route('portal.invoice.submitProof', $invoice) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                @csrf
                <div class="sm:col-span-3">
                    <label class="text-xs text-slate-500">Amount paid *</label>
                    <input type="number" min="0.01" step="0.01" name="amount" value="{{ $invoice->balance }}" class="input font-mono" required>
                </div>
                <div class="sm:col-span-3">
                    <label class="text-xs text-slate-500">Method *</label>
                    <select name="method" class="select" required>
                        <option value="mpesa">M-Pesa</option>
                        <option value="airtel">Airtel Money</option>
                        <option value="halopesa">HaloPesa</option>
                        <option value="yas">Yas</option>
                        <option value="nmb">NMB</option>
                        <option value="crdb">CRDB</option>
                        <option value="nbc">NBC</option>
                        <option value="transfer">Bank transfer</option>
                        <option value="cash">Cash</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label class="text-xs text-slate-500">Reference</label>
                    <input type="text" name="reference" class="input font-mono" placeholder="Bank ref / M-Pesa code">
                </div>
                <div class="sm:col-span-3">
                    <label class="text-xs text-slate-500">Date</label>
                    <input type="date" name="payment_date" value="{{ now()->toDateString() }}" class="input">
                </div>
                <div class="sm:col-span-8">
                    <label class="text-xs text-slate-500">Proof (jpg/png/pdf, max 5 MB)</label>
                    <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="input">
                </div>
                <div class="sm:col-span-4 flex items-end">
                    <button type="submit" class="btn-primary w-full">Submit for review</button>
                </div>
                <div class="sm:col-span-12">
                    <label class="text-xs text-slate-500">Notes</label>
                    <textarea name="notes" rows="2" class="input textarea" placeholder="Anything we should know"></textarea>
                </div>
            </form>
        </div>
    @endif

    <div class="card card-pad">
        <h2 class="text-base font-semibold mb-3">Receipts</h2>
        @if ($invoice->receipts->isEmpty())
            <p class="text-sm text-slate-500">No receipts yet.</p>
        @else
            <ul class="divide-y divide-surface-border -mx-2">
                @foreach ($invoice->receipts as $r)
                    <li class="px-2 py-2 flex items-center justify-between text-sm">
                        <div>
                            <div class="font-mono text-xs">{{ $r->number }}</div>
                            <div class="text-xs text-slate-500">{{ $r->receipt_date?->format('d M Y') }} · TZS {{ number_format((float) $r->amount, 2) }} · {{ ucfirst($r->status) }}</div>
                        </div>
                        <a href="{{ route('portal.receipt', $r) }}" target="_blank" rel="noopener" class="text-inteki-700 hover:underline">Print</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
