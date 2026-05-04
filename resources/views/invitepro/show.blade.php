@extends('layouts.app')

@section('title', $event->name)

@php
    $statusBadge = [
        'draft'            => 'badge-draft',
        'package_selected' => 'badge bg-violet-100 text-violet-700',
        'awaiting_payment' => 'badge-pending',
        'ready'            => 'badge-approved',
        'sending'          => 'badge bg-sky-100 text-sky-800',
        'in_progress'      => 'badge bg-amber-100 text-amber-800',
        'completed'        => 'badge-paid',
        'cancelled'        => 'badge-rejected',
    ];
    $guestBadge = [
        'not_sent'       => 'badge-draft',
        'sent'           => 'badge bg-blue-100 text-blue-700',
        'delivered'      => 'badge bg-sky-100 text-sky-800',
        'failed'         => 'badge bg-red-100 text-red-700',
        'confirmed'      => 'badge-approved',
        'declined'       => 'badge-rejected',
        'representative' => 'badge bg-violet-100 text-violet-700',
        'scanned'        => 'badge-paid',
        'duplicate_scan' => 'badge bg-amber-100 text-amber-800',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('invitepro.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $event->name }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="font-mono">{{ $event->number }}</span>
                    · <span class="{{ $statusBadge[$event->status] ?? 'badge-draft' }}">{{ $statuses[$event->status] ?? $event->status }}</span>
                    · <span class="badge bg-slate-100 text-slate-700">{{ $types[$event->event_type] ?? $event->event_type }}</span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('invitepro.events.edit', $event) }}" class="btn-secondary">Edit</a>
            <a href="{{ route('invitepro.events.guests.create', $event) }}" class="btn-primary">+ Add guest</a>
            <form method="POST" action="{{ route('invitepro.events.destroy', $event) }}"
                  onsubmit="return confirm('Archive this event? Guests will also be archived.');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Event detail</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">Brand</dt><dd>{{ $event->brand?->name }}</dd></div>
                <div><dt class="text-slate-500">Client</dt><dd>
                    @if ($event->client)
                        <a href="{{ route('clients.show', $event->client) }}" class="text-inteki-700 hover:underline">{{ $event->client->name }}</a>
                    @else — @endif
                </dd></div>
                <div><dt class="text-slate-500">Date</dt><dd>{{ $event->event_date?->format('l, M j Y · H:i') }}</dd></div>
                <div><dt class="text-slate-500">Operator</dt><dd>{{ $event->operator?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Package</dt><dd>{{ $event->package?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Estimated guests</dt><dd class="tabular-nums">{{ $event->estimated_guests }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Venue</dt><dd>{{ $event->venue_name }}@if ($event->region) · {{ $event->region }}@endif</dd></div>
                @if ($event->venue_address)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Address</dt><dd class="whitespace-pre-wrap">{{ $event->venue_address }}</dd></div>
                @endif
                @if ($event->map_url)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Map</dt><dd><a href="{{ $event->map_url }}" target="_blank" class="text-inteki-700 hover:underline break-all">{{ $event->map_url }}</a></dd></div>
                @endif
            </dl>

            @if (! empty($event->channels))
                <div class="pt-2 border-t border-surface-border">
                    <div class="text-xs text-slate-500 mb-1">Distribution channels</div>
                    <div class="flex gap-2">
                        @foreach ($event->channels as $ch)
                            <span class="badge bg-slate-100 text-slate-700">{{ ucfirst($ch) }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Guest stats</h2>
                <dl class="text-sm space-y-1">
                    <div class="flex justify-between"><dt class="text-slate-500">Total</dt><dd class="tabular-nums font-medium">{{ $stats['total'] }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Sent</dt><dd class="tabular-nums">{{ $stats['sent'] }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Confirmed</dt><dd class="tabular-nums text-emerald-700">{{ $stats['confirmed'] }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Declined</dt><dd class="tabular-nums text-red-700">{{ $stats['declined'] }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Scanned in</dt><dd class="tabular-nums">{{ $stats['scanned'] }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">VIP</dt><dd class="tabular-nums">{{ $stats['vip'] }}</dd></div>
                </dl>
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Finance</h2>
                <dl class="text-sm space-y-1">
                    @if (! empty($finance['package_price']))
                        <div class="flex justify-between"><dt class="text-slate-500">Package price</dt><dd class="tabular-nums">{{ number_format($finance['package_price'], 2) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-500">Invoiced</dt><dd class="tabular-nums">{{ number_format($finance['revenue_total'], 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Paid</dt><dd class="tabular-nums text-emerald-700">{{ number_format($finance['revenue_paid'], 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Outstanding</dt><dd class="tabular-nums {{ $finance['revenue_due'] > 0 ? 'text-amber-700' : '' }}">{{ number_format($finance['revenue_due'], 2) }}</dd></div>
                    <div class="flex justify-between border-t border-surface-border pt-1 mt-1"><dt class="text-slate-500">Costs</dt><dd class="tabular-nums">{{ number_format($finance['cost_total'], 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Margin</dt><dd class="tabular-nums font-medium {{ $finance['margin'] >= 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ number_format($finance['margin'], 2) }}</dd></div>
                </dl>
            </div>
        </div>
    </div>

    @if ($invoices->isNotEmpty() || $expenses->isNotEmpty())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-6">
            <div class="card overflow-hidden">
                <div class="px-4 py-2 border-b border-surface-border flex items-center justify-between">
                    <h2 class="text-base font-semibold">Invoices ({{ $invoices->count() }})</h2>
                    @if ($event->client_id)
                        <a href="{{ route('invoices.create', ['client_id' => $event->client_id, 'brand_id' => $event->brand_id]) }}" class="text-xs text-inteki-700 hover:underline">+ New invoice</a>
                    @endif
                </div>
                @if ($invoices->isEmpty())
                    <div class="px-4 py-6 text-center text-sm text-slate-500">No invoices linked yet.</div>
                @else
                    <table class="data-table">
                        <thead><tr><th>Number</th><th>Date</th><th class="text-right">Total</th><th class="text-right">Balance</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($invoices as $inv)
                                <tr>
                                    <td><a href="{{ route('invoices.show', $inv) }}" class="text-inteki-700 hover:underline font-mono text-xs">{{ $inv->number }}</a></td>
                                    <td class="text-sm text-slate-600">{{ $inv->invoice_date?->format('Y-m-d') }}</td>
                                    <td class="text-right tabular-nums">{{ number_format((float) $inv->grand_total, 2) }}</td>
                                    <td class="text-right tabular-nums {{ (float) $inv->balance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ number_format((float) $inv->balance, 2) }}</td>
                                    <td><span class="badge bg-slate-100 text-slate-700 !text-[10px]">{{ $inv->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <div class="card overflow-hidden">
                <div class="px-4 py-2 border-b border-surface-border flex items-center justify-between">
                    <h2 class="text-base font-semibold">Expenses ({{ $expenses->count() }})</h2>
                    <a href="{{ route('expenses.create') }}?brand_id={{ $event->brand_id }}&expense_type=invitepro_event" class="text-xs text-inteki-700 hover:underline">+ New expense</a>
                </div>
                @if ($expenses->isEmpty())
                    <div class="px-4 py-6 text-center text-sm text-slate-500">No expenses linked yet.</div>
                @else
                    <table class="data-table">
                        <thead><tr><th>Number</th><th>Date</th><th class="text-right">Amount</th><th class="text-right">Paid</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($expenses as $ex)
                                <tr>
                                    <td><a href="{{ route('expenses.show', $ex) }}" class="text-inteki-700 hover:underline font-mono text-xs">{{ $ex->number }}</a></td>
                                    <td class="text-sm text-slate-600">{{ $ex->expense_date?->format('Y-m-d') }}</td>
                                    <td class="text-right tabular-nums">{{ number_format((float) $ex->amount, 2) }}</td>
                                    <td class="text-right tabular-nums">{{ number_format((float) $ex->paid_amount, 2) }}</td>
                                    <td><span class="badge bg-slate-100 text-slate-700 !text-[10px]">{{ $ex->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    @endif

    <div class="mt-6">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-semibold">Guests</h2>
            <a href="{{ route('invitepro.events.guests.create', $event) }}" class="text-sm text-inteki-700 hover:underline">Add guest</a>
        </div>

        <div class="hidden md:block table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Card</th><th>Name</th><th>Phone</th><th>Type</th>
                        <th>Side</th><th>Table</th><th>Status</th><th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($guests as $g)
                        <tr>
                            <td class="font-mono text-xs text-slate-700">{{ $g->card_number }}</td>
                            <td>
                                <div class="font-medium text-slate-800">{{ $g->name }}</div>
                                @if ($g->is_vip) <span class="badge bg-amber-100 text-amber-800 text-[10px]">VIP</span> @endif
                            </td>
                            <td class="text-slate-700">{{ $g->phone }}</td>
                            <td><span class="badge bg-slate-100 text-slate-700">{{ ucfirst($g->card_type) }} · {{ $g->allowed_guests }}</span></td>
                            <td class="text-sm text-slate-600">{{ $g->side ? ucfirst($g->side) : '—' }}</td>
                            <td class="text-sm text-slate-600">{{ $g->table_number ?? '—' }}</td>
                            <td><span class="{{ $guestBadge[$g->status] ?? 'badge-draft' }}">{{ ucwords(str_replace('_', ' ', $g->status)) }}</span></td>
                            <td class="text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('invitepro.guests.scan', $g) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs text-inteki-700 hover:underline">Scan</button>
                                </form>
                                <span class="text-slate-300 mx-1">·</span>
                                <a href="{{ route('invitepro.guests.edit', $g) }}" class="text-xs text-inteki-700 hover:underline">Edit</a>
                                <span class="text-slate-300 mx-1">·</span>
                                <form method="POST" action="{{ route('invitepro.guests.destroy', $g) }}" class="inline" onsubmit="return confirm('Remove guest {{ $g->name }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-600 hover:underline">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No guests yet — add the first one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="md:hidden space-y-2">
            @forelse ($guests as $g)
                <div class="card card-pad">
                    <div class="flex items-start justify-between gap-2 mb-1">
                        <div class="font-medium text-slate-800">{{ $g->name }}</div>
                        <span class="{{ $guestBadge[$g->status] ?? 'badge-draft' }}">{{ ucwords(str_replace('_', ' ', $g->status)) }}</span>
                    </div>
                    <div class="text-xs text-slate-500">{{ $g->card_number }} · {{ $g->phone }}</div>
                    <div class="mt-2 flex items-center gap-2 text-xs">
                        <span class="badge bg-slate-100 text-slate-700">{{ ucfirst($g->card_type) }} · {{ $g->allowed_guests }}</span>
                        @if ($g->is_vip) <span class="badge bg-amber-100 text-amber-800">VIP</span> @endif
                    </div>
                </div>
            @empty
                <div class="card card-pad text-center text-slate-500 text-sm">No guests yet.</div>
            @endforelse
        </div>

        <div class="mt-4">{{ $guests->links() }}</div>
    </div>
@endsection
