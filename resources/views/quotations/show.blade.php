@extends('layouts.app')

@section('title', $quotation->number)

@php
    $statusBadge = [
        'draft'            => 'badge-draft',
        'pending_approval' => 'badge-pending',
        'approved'         => 'badge-approved',
        'sent'             => 'badge bg-blue-100 text-blue-700',
        'viewed'           => 'badge bg-sky-100 text-sky-800',
        'accepted'         => 'badge-paid',
        'rejected'         => 'badge bg-red-100 text-red-700',
        'expired'          => 'badge-overdue',
        'converted'        => 'badge-info',
        'cancelled'        => 'badge-rejected',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('quotations.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-mono">{{ $quotation->number }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="{{ $statusBadge[$quotation->status] ?? 'badge-draft' }}">{{ $statuses[$quotation->status] ?? $quotation->status }}</span>
                    · {{ $quotation->brand?->name }}
                    · {{ $quotation->client?->name }}
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @can('invoice.create')
                @if ($quotation->status === 'converted')
                    <span class="badge bg-emerald-50 text-emerald-700">Converted to invoice</span>
                @elseif (in_array($quotation->status, ['draft','pending_approval']))
                    <form method="POST" action="{{ route('quotations.convert', $quotation) }}">
                        @csrf
                        <button type="submit" class="btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            Approve & create invoice
                        </button>
                    </form>
                @else
                    <a href="{{ route('invoices.create', ['from_quotation' => $quotation->id]) }}" class="btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        Create invoice
                    </a>
                @endif
            @endcan
            <a href="{{ route('quotations.edit', $quotation) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('quotations.destroy', $quotation) }}"
                  onsubmit="return confirm('Archive this quotation?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                <div><div class="text-slate-500 text-xs">Date</div><div>{{ $quotation->quotation_date?->format('M j, Y') }}</div></div>
                <div><div class="text-slate-500 text-xs">Valid until</div><div>{{ $quotation->valid_until?->format('M j, Y') }}</div></div>
                <div><div class="text-slate-500 text-xs">Currency</div><div>{{ $quotation->currency }}</div></div>
                <div><div class="text-slate-500 text-xs">Prepared by</div><div>{{ $quotation->preparedBy?->name ?? '—' }}</div></div>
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
                        @foreach ($quotation->items as $it)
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

            @if ($quotation->terms || $quotation->notes)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                    @if ($quotation->terms)
                        <div>
                            <div class="text-xs text-slate-500 mb-1">Terms</div>
                            <p class="text-sm whitespace-pre-wrap text-slate-700">{{ $quotation->terms }}</p>
                        </div>
                    @endif
                    @if ($quotation->notes)
                        <div>
                            <div class="text-xs text-slate-500 mb-1">Notes</div>
                            <p class="text-sm whitespace-pre-wrap text-slate-700">{{ $quotation->notes }}</p>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Totals</h2>
                <dl class="text-sm space-y-1">
                    <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="tabular-nums">{{ number_format($quotation->subtotal, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd class="tabular-nums">{{ number_format($quotation->discount_total, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Tax</dt><dd class="tabular-nums">{{ number_format($quotation->tax_total, 2) }}</dd></div>
                    <div class="flex justify-between pt-2 mt-1 border-t border-surface-border font-semibold">
                        <dt>Grand total</dt><dd class="tabular-nums">{{ $quotation->currency }} {{ number_format($quotation->grand_total, 2) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Audit</h2>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>Created {{ $quotation->created_at?->diffForHumans() }}</li>
                    <li>Updated {{ $quotation->updated_at?->diffForHumans() }}</li>
                    @if ($quotation->sent_at)     <li>Sent {{ $quotation->sent_at?->format('M j Y, H:i') }}</li> @endif
                    @if ($quotation->approved_at) <li>Approved {{ $quotation->approved_at?->format('M j Y, H:i') }} by {{ $quotation->approvedBy?->name }}</li> @endif
                </ul>
            </div>
        </div>
    </div>
@endsection
