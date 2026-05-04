@extends('layouts.app')

@section('title', $job->title)

@php
    $statusBadge = [
        'new_request'             => 'badge bg-sky-100 text-sky-800',
        'quotation_sent'          => 'badge bg-blue-100 text-blue-700',
        'awaiting_payment'        => 'badge-pending',
        'design'                  => 'badge bg-violet-100 text-violet-700',
        'awaiting_approval'       => 'badge-pending',
        'approved'                => 'badge-approved',
        'materials_reserved'      => 'badge bg-indigo-100 text-indigo-700',
        'in_production'           => 'badge bg-amber-100 text-amber-800',
        'ready_delivery'          => 'badge-info',
        'installation_scheduled'  => 'badge bg-cyan-100 text-cyan-800',
        'installed'               => 'badge-paid',
        'awaiting_final_payment'  => 'badge-partial',
        'closed'                  => 'badge bg-emerald-100 text-emerald-800',
        'cancelled'               => 'badge-rejected',
    ];
    $priorityBadge = [
        'normal'  => 'badge bg-slate-100 text-slate-700',
        'urgent'  => 'badge bg-amber-100 text-amber-800',
        'express' => 'badge bg-red-100 text-red-700',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('printing.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $job->title }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="font-mono">{{ $job->number }}</span>
                    · <span class="{{ $statusBadge[$job->status] ?? 'badge-draft' }}">{{ $statuses[$job->status] ?? $job->status }}</span>
                    · <span class="{{ $priorityBadge[$job->priority] ?? 'badge-draft' }}">{{ $priorities[$job->priority] ?? $job->priority }}</span>
                    @if ($job->isOutsourced())
                        · <span class="badge bg-violet-100 text-violet-700">Outsourced</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('printing.edit', $job) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('printing.destroy', $job) }}"
                  onsubmit="return confirm('Archive this printing job?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Specs</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">Brand</dt><dd>{{ $job->brand?->name }}</dd></div>
                <div><dt class="text-slate-500">Client</dt><dd>
                    @if ($job->client)
                        <a href="{{ route('clients.show', $job->client) }}" class="text-inteki-700 hover:underline">{{ $job->client->name }}</a>
                    @else — @endif
                </dd></div>
                <div><dt class="text-slate-500">Service</dt><dd>{{ $job->service?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Service type</dt><dd>{{ $job->service_type }}</dd></div>
                <div><dt class="text-slate-500">Quantity</dt><dd class="tabular-nums">{{ rtrim(rtrim(number_format($job->quantity, 2), '0'), '.') }}</dd></div>
                <div><dt class="text-slate-500">Size</dt><dd>{{ $job->size ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Material</dt><dd>{{ $job->material ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Deadline</dt><dd>{{ $job->deadline?->format('M j Y, H:i') ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Location</dt><dd>{{ $job->location ?? '—' }}</dd></div>
            </dl>

            <div class="flex flex-wrap gap-2 pt-2 border-t border-surface-border">
                @if ($job->design_required)       <span class="badge bg-violet-100 text-violet-700">Design</span> @endif
                @if ($job->installation_required) <span class="badge bg-cyan-100 text-cyan-800">Installation</span> @endif
                @if ($job->delivery_required)     <span class="badge bg-blue-100 text-blue-700">Delivery</span> @endif
            </div>

            <div class="pt-2 border-t border-surface-border">
                <h3 class="text-sm font-semibold text-slate-700 mb-2">Assignments</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                    <div><div class="text-xs text-slate-500">Designer</div><div>{{ $job->designer?->full_name ?? '—' }}</div></div>
                    <div><div class="text-xs text-slate-500">Production</div><div>{{ $job->productionStaff?->full_name ?? '—' }}</div></div>
                    <div><div class="text-xs text-slate-500">Installer</div><div>{{ $job->installer?->full_name ?? '—' }}</div></div>
                </div>
            </div>

            @if ($job->notes)
                <div class="pt-2 border-t border-surface-border">
                    <div class="text-xs text-slate-500 mb-1">Notes</div>
                    <p class="text-sm whitespace-pre-wrap text-slate-700">{{ $job->notes }}</p>
                </div>
            @endif

            @if ($job->isOutsourced())
                <div class="pt-2 border-t border-surface-border">
                    <h3 class="text-sm font-semibold text-slate-700 mb-2">Outsourced production</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-2 gap-x-6 text-sm">
                        <div><dt class="text-slate-500">Supplier</dt><dd class="text-slate-800">{{ $job->outsourcedSupplier?->name ?? '—' }}</dd></div>
                        <div><dt class="text-slate-500">Outsource cost</dt><dd class="tabular-nums">TZS {{ number_format((float) $job->outsourced_cost, 2) }}</dd></div>
                        @if ($job->outsourced_invoice_ref)
                            <div><dt class="text-slate-500">Supplier invoice ref</dt><dd class="font-mono text-xs">{{ $job->outsourced_invoice_ref }}</dd></div>
                        @endif
                        @if ($job->outsourcedExpense)
                            <div>
                                <dt class="text-slate-500">Linked expense</dt>
                                <dd>
                                    <a href="{{ route('expenses.show', $job->outsourced_expense_id) }}" class="text-inteki-700 hover:underline font-mono text-xs">{{ $job->outsourcedExpense->number }}</a>
                                    <span class="badge bg-slate-50 text-slate-700 ml-1 !text-xs">{{ $job->outsourcedExpense->status }}</span>
                                </dd>
                            </div>
                        @endif
                    </dl>
                    <p class="text-xs text-slate-500 mt-2">In-house material tracking is disabled — the supplier provides the materials.</p>
                </div>
            @else
            <div class="pt-2 border-t border-surface-border">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-sm font-semibold text-slate-700">Materials</h3>
                    <span class="text-xs text-slate-500">{{ $job->materials->count() }} planned · {{ $job->materials->where('quantity_consumed', '>', 0)->count() }} consumed</span>
                </div>

                @can('printing.edit')
                    <form method="POST" action="{{ route('printing.materials.plan', $job) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end mb-3">
                        @csrf
                        <div class="sm:col-span-7">
                            <label class="text-xs text-slate-500">Stock item</label>
                            <select name="stock_item_id" class="select" required>
                                <option value="">— Pick from stock —</option>
                                @foreach ($stockOptions as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }} · {{ rtrim(rtrim(number_format((float) $s->on_hand, 3), '0'), '.') }} {{ $s->unit }} on hand</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="text-xs text-slate-500">Planned qty</label>
                            <input type="number" step="0.001" min="0.001" name="quantity_planned" class="input font-mono" required>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="btn-primary w-full">Plan</button>
                        </div>
                    </form>
                @endcan

                @if ($job->materials->isEmpty())
                    <div class="text-sm text-slate-500">No materials planned.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Item</th><th class="text-right">Planned</th><th class="text-right">Consumed</th><th class="text-right">On hand</th><th>Status</th><th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($job->materials as $m)
                                    @php
                                        $planned   = (float) $m->quantity_planned;
                                        $consumed  = (float) $m->quantity_consumed;
                                        $remaining = max(0, $planned - $consumed);
                                        $insufficient = $m->item && (float) $m->item->on_hand < $remaining;
                                    @endphp
                                    <tr>
                                        <td>
                                            <a href="{{ route('stock.show', $m->item) }}" class="font-medium text-slate-800 hover:underline">{{ $m->item?->name ?? '—' }}</a>
                                            <div class="text-xs text-slate-500">{{ $m->item?->unit }}</div>
                                        </td>
                                        <td class="text-right tabular-nums">{{ rtrim(rtrim(number_format($planned, 3), '0'), '.') }}</td>
                                        <td class="text-right tabular-nums">
                                            {{ rtrim(rtrim(number_format($consumed, 3), '0'), '.') }}
                                            @if ($m->consumed_at)
                                                <div class="text-xs text-slate-500">{{ $m->consumed_at->format('Y-m-d H:i') }}</div>
                                                @if ($m->consumedBy)
                                                    <div class="text-xs text-slate-500">by {{ $m->consumedBy->name }}</div>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="text-right tabular-nums {{ $insufficient ? 'text-amber-700 font-medium' : '' }}">{{ rtrim(rtrim(number_format((float) $m->item?->on_hand, 3), '0'), '.') }}</td>
                                        <td>
                                            @if ($consumed >= $planned && $planned > 0)
                                                <span class="badge bg-emerald-50 text-emerald-700">Consumed</span>
                                            @elseif ($consumed > 0)
                                                <span class="badge bg-sky-50 text-sky-700">Partial</span>
                                            @else
                                                <span class="badge bg-slate-100 text-slate-700">Planned</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            @can('printing.edit')
                                                <form method="POST" action="{{ route('printing.materials.consume', [$job, $m]) }}" class="inline-flex items-center gap-1">
                                                    @csrf
                                                    <input type="number" step="0.001" min="0" name="quantity_consumed" value="{{ rtrim(rtrim(number_format($consumed > 0 ? $consumed : $planned, 3), '0'), '.') }}" class="input !h-8 !w-20 font-mono">
                                                    <button type="submit" class="btn-secondary !h-8">Consume</button>
                                                </form>
                                                @if ($consumed == 0)
                                                    <form method="POST" action="{{ route('printing.materials.remove', [$job, $m]) }}" class="inline" onsubmit="return confirm('Remove this material from plan?');">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="text-red-600 text-xs hover:underline ml-1">×</button>
                                                    </form>
                                                @endif
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            @endif
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Costing</h2>
                <dl class="text-sm space-y-1">
                    <div class="flex justify-between"><dt class="text-slate-500">Material</dt><dd class="tabular-nums">{{ number_format($job->material_cost, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Labour</dt><dd class="tabular-nums">{{ number_format($job->labour_cost, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Transport</dt><dd class="tabular-nums">{{ number_format($job->transport_cost, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Design</dt><dd class="tabular-nums">{{ number_format($job->design_cost, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Installation</dt><dd class="tabular-nums">{{ number_format($job->installation_cost, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Other</dt><dd class="tabular-nums">{{ number_format($job->other_cost, 2) }}</dd></div>
                    <div class="flex justify-between pt-2 mt-1 border-t border-surface-border font-semibold">
                        <dt>Total cost</dt><dd class="tabular-nums">{{ number_format($job->total_cost, 2) }}</dd>
                    </div>
                    <div class="flex justify-between"><dt class="text-slate-500">Selling price</dt><dd class="tabular-nums">{{ number_format($job->selling_price, 2) }}</dd></div>
                    <div class="flex justify-between font-semibold">
                        <dt>Profit</dt>
                        <dd class="tabular-nums {{ $job->expected_profit < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format($job->expected_profit, 2) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-2">Audit</h2>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>Created {{ $job->created_at?->diffForHumans() }}</li>
                    <li>Updated {{ $job->updated_at?->diffForHumans() }}</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
