@extends('layouts.app')

@section('title', $invoice->number)

@php
    $statusBadge = [
        'draft'            => 'badge-draft',
        'pending_approval' => 'badge-pending',
        'approved'         => 'badge-approved',
        'sent'             => 'badge bg-blue-100 text-blue-700',
        'viewed'           => 'badge bg-sky-100 text-sky-800',
        'partial'          => 'badge-partial',
        'paid'             => 'badge-paid',
        'overdue'          => 'badge-overdue',
        'cancelled'        => 'badge-rejected',
        'refunded'         => 'badge bg-fuchsia-100 text-fuchsia-700',
        'written_off'      => 'badge bg-stone-100 text-stone-700',
        'converted'        => 'badge bg-violet-100 text-violet-700',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('invoices.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-mono">{{ $invoice->number }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="{{ $statusBadge[$invoice->status] ?? 'badge-draft' }}">{{ $statuses[$invoice->status] ?? $invoice->status }}</span>
                    · <span class="badge bg-slate-100 text-slate-700">{{ $types[$invoice->invoice_type] ?? $invoice->invoice_type }}</span>
                    · {{ $invoice->brand?->name }}
                    · {{ $invoice->client?->name }}
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @can('invoice.print')
                <a href="{{ route('invoices.print', $invoice) }}" target="_blank" rel="noopener" class="btn-secondary">Print / PDF</a>
            @endcan
            <a href="{{ route('invoices.edit', $invoice) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('invoices.destroy', $invoice) }}"
                  onsubmit="return confirm('Archive this invoice?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                <div><div class="text-slate-500 text-xs">Invoice date</div><div>{{ $invoice->invoice_date?->format('M j, Y') }}</div></div>
                <div><div class="text-slate-500 text-xs">Due date</div><div>{{ $invoice->due_date?->format('M j, Y') }}</div></div>
                <div><div class="text-slate-500 text-xs">Currency</div><div>{{ $invoice->currency }}</div></div>
                <div><div class="text-slate-500 text-xs">Allocation</div><div>{{ ucfirst(str_replace('_', ' ', $invoice->allocation_type)) }}</div></div>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item</th><th>Unit</th><th class="text-right">Qty</th>
                            <th class="text-right">Price</th><th class="text-right">Discount</th>
                            <th class="text-right">Tax %</th><th class="text-right">Line total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoice->items as $it)
                            <tr>
                                <td>
                                    <div class="font-medium text-slate-800">{{ $it->name }}</div>
                                    @if ($it->description) <div class="text-xs text-slate-500">{{ $it->description }}</div> @endif
                                </td>
                                <td class="text-slate-600">{{ $it->unit }}</td>
                                <td class="text-right tabular-nums">{{ rtrim(rtrim(number_format($it->quantity, 2), '0'), '.') }}</td>
                                <td class="text-right tabular-nums">{{ number_format($it->unit_price, 2) }}</td>
                                <td class="text-right tabular-nums">{{ number_format($it->discount, 2) }}</td>
                                <td class="text-right tabular-nums">{{ rtrim(rtrim(number_format($it->tax_rate, 2), '0'), '.') }}</td>
                                <td class="text-right tabular-nums font-medium">{{ number_format($it->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($invoice->terms || $invoice->notes || $invoice->payment_instructions)
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                    @if ($invoice->payment_instructions)
                        <div>
                            <div class="text-xs text-slate-500 mb-1">Payment instructions</div>
                            <p class="text-sm whitespace-pre-wrap text-slate-700">{{ $invoice->payment_instructions }}</p>
                        </div>
                    @endif
                    @if ($invoice->terms)
                        <div>
                            <div class="text-xs text-slate-500 mb-1">Terms</div>
                            <p class="text-sm whitespace-pre-wrap text-slate-700">{{ $invoice->terms }}</p>
                        </div>
                    @endif
                    @if ($invoice->notes)
                        <div>
                            <div class="text-xs text-slate-500 mb-1">Notes</div>
                            <p class="text-sm whitespace-pre-wrap text-slate-700">{{ $invoice->notes }}</p>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="space-y-4">
            @include('partials.inline-actions', [
                'inlineSubject'     => $invoice,
                'inlineTitle'       => 'invoice ' . $invoice->number,
                'inlineBrandId'     => $invoice->brand_id,
                'inlineClientId'    => $invoice->client_id,
                'inlineRecipient'   => $invoice->client?->whatsapp ?: $invoice->client?->phone,
                'inlineDefaultBody' => 'Hi ' . ($invoice->client?->name ?? '') . ', your invoice ' . $invoice->number . ' has a balance of ' . $invoice->currency . ' ' . number_format((float) $invoice->balance, 2) . '. Please process at your convenience. Thank you.',
            ])

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Totals</h2>
                <dl class="text-sm space-y-1">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="tabular-nums">{{ number_format($invoice->subtotal, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd class="tabular-nums">{{ number_format($invoice->discount_total, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Tax</dt><dd class="tabular-nums">{{ number_format($invoice->tax_total, 2) }}</dd></div>
                    <div class="flex justify-between pt-2 mt-1 border-t border-surface-border font-semibold">
                        <dt>Grand total</dt><dd class="tabular-nums">{{ $invoice->currency }} {{ number_format($invoice->grand_total, 2) }}</dd>
                    </div>
                    <div class="flex justify-between"><dt class="text-slate-500">Paid</dt><dd class="tabular-nums text-emerald-700">{{ number_format($invoice->paid_total, 2) }}</dd></div>
                    <div class="flex justify-between font-semibold">
                        <dt>Balance</dt><dd class="tabular-nums {{ $invoice->balance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ number_format($invoice->balance, 2) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Payments</h2>
                @if ($invoice->payments->count())
                    <ul class="divide-y divide-surface-border -mx-2">
                        @foreach ($invoice->payments as $p)
                            <li class="px-2 py-2 flex items-center justify-between text-sm">
                                <div>
                                    <div class="font-mono text-xs text-slate-700">{{ $p->number }}</div>
                                    <div class="text-xs text-slate-500">{{ ucfirst($p->method) }} · {{ $p->payment_date?->format('M j, Y') }}</div>
                                </div>
                                <div class="tabular-nums font-medium">{{ number_format($p->amount, 2) }}</div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-slate-500">No payments yet.</p>
                @endif
                @can('payment.create')
                    @if ($invoice->balance > 0 && ! in_array($invoice->status, ['cancelled','refunded','written_off']))
                        <a href="{{ route('payments.create', ['invoice_id' => $invoice->id]) }}" class="btn-primary w-full mt-2">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                            Record payment
                        </a>
                    @elseif ($invoice->balance <= 0 && $invoice->grand_total > 0)
                        <div class="text-center text-xs text-emerald-700 mt-2 font-medium">Fully paid</div>
                    @endif
                @endcan
            </div>

            @if ($invoice->sourceProforma || $invoice->taxInvoice->isNotEmpty() || $invoice->quotation)
                <div class="card card-pad">
                    <h2 class="text-base font-semibold mb-3">Linked documents</h2>
                    <ul class="text-sm space-y-2">
                        @if ($invoice->quotation)
                            <li class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Source quotation</span>
                                <a href="{{ route('quotations.show', $invoice->quotation_id) }}" class="text-inteki-700 hover:underline font-mono text-xs">{{ $invoice->quotation->number }}</a>
                            </li>
                        @endif
                        @if ($invoice->sourceProforma)
                            <li class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Source proforma</span>
                                <a href="{{ route('invoices.show', $invoice->source_proforma_id) }}" class="text-inteki-700 hover:underline font-mono text-xs">{{ $invoice->sourceProforma->number }}</a>
                            </li>
                        @endif
                        @foreach ($invoice->taxInvoice as $ti)
                            <li class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Tax invoice</span>
                                <a href="{{ route('invoices.show', $ti) }}" class="text-inteki-700 hover:underline font-mono text-xs">
                                    {{ $ti->number }}
                                    <span class="badge bg-emerald-50 text-emerald-700 ml-1 !text-[10px]">{{ $ti->status }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @include('partials.activity-stream', ['streamSubject' => $invoice])

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Lifecycle</h2>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>Created {{ $invoice->created_at?->diffForHumans() }}</li>
                    <li>Updated {{ $invoice->updated_at?->diffForHumans() }}</li>
                    @if ($invoice->sent_at)     <li>Sent {{ $invoice->sent_at->format('M j Y, H:i') }}</li> @endif
                    @if ($invoice->approved_at) <li>Approved {{ $invoice->approved_at->format('M j Y, H:i') }} by {{ $invoice->approvedBy?->name }}</li> @endif
                </ul>
            </div>
        </div>
    </div>
@endsection
