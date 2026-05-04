@extends('layouts.app')

@section('title', $item->name . ' · stock')

@php
    $low = $item->isLowStock();
    $typeChip = [
        'receipt'     => 'bg-emerald-50 text-emerald-700',
        'issue'       => 'bg-amber-50 text-amber-700',
        'consumption' => 'bg-violet-50 text-violet-700',
        'adjustment'  => 'bg-slate-100 text-slate-700',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('stock.index') }}" class="ico-btn mt-1"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $item->name }}</h1>
                <div class="text-sm text-slate-500">
                    SKU <span class="font-mono">{{ $item->sku ?? '—' }}</span>
                    · {{ ucfirst($item->category ?? 'uncategorised') }}
                    · {{ $item->brand?->name ?? 'Shared' }}
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('stock.edit', $item) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('stock.destroy', $item) }}" onsubmit="return confirm('Delete this stock item? Movement history will be lost.');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
        <div class="card card-pad">
            <div class="text-xs uppercase tracking-wide text-slate-500">On hand</div>
            <div class="text-2xl font-semibold tabular-nums {{ $low ? 'text-amber-700' : '' }}">
                {{ rtrim(rtrim(number_format((float) $item->on_hand, 3), '0'), '.') }} <span class="text-base text-slate-500">{{ $item->unit }}</span>
            </div>
            @if ($low) <div class="text-xs text-amber-700 mt-1">Below reorder threshold ({{ rtrim(rtrim(number_format((float) $item->reorder_threshold, 3), '0'), '.') }} {{ $item->unit }})</div> @endif
        </div>
        <div class="card card-pad">
            <div class="text-xs uppercase tracking-wide text-slate-500">Cost / unit</div>
            <div class="text-2xl font-semibold tabular-nums">TZS {{ number_format((float) $item->cost_price, 2) }}</div>
        </div>
        <div class="card card-pad">
            <div class="text-xs uppercase tracking-wide text-slate-500">On-hand value</div>
            <div class="text-2xl font-semibold tabular-nums">TZS {{ number_format((float) $item->on_hand * (float) $item->cost_price, 2) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
        <div class="card card-pad">
            <h2 class="text-base font-semibold mb-3">Receive stock</h2>
            <form method="POST" action="{{ route('stock.receive', $item) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-3">
                    <label class="text-xs text-slate-500">Quantity</label>
                    <input type="number" step="0.001" min="0.001" name="quantity" class="input font-mono" required>
                </div>
                <div class="sm:col-span-3">
                    <label class="text-xs text-slate-500">Unit cost (override)</label>
                    <input type="number" step="0.01" min="0" name="unit_cost" class="input font-mono" placeholder="{{ number_format((float) $item->cost_price, 2) }}">
                </div>
                <div class="sm:col-span-3">
                    <label class="text-xs text-slate-500">Reference</label>
                    <input type="text" name="reference" class="input" placeholder="GRN / invoice #">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="btn-primary w-full">Receive</button>
                </div>
                <div class="sm:col-span-12">
                    <label class="text-xs text-slate-500">Note</label>
                    <input type="text" name="note" class="input" placeholder="Supplier delivery, batch info…">
                </div>
            </form>
        </div>

        <div class="card card-pad">
            <h2 class="text-base font-semibold mb-3">Adjust stock</h2>
            <form method="POST" action="{{ route('stock.adjust', $item) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-4">
                    <label class="text-xs text-slate-500">Delta (+/−)</label>
                    <input type="number" step="0.001" name="delta" class="input font-mono" required placeholder="-1.5 or 3">
                </div>
                <div class="sm:col-span-8">
                    <label class="text-xs text-slate-500">Reason *</label>
                    <input type="text" name="note" class="input" required placeholder="Damaged, count correction, etc.">
                </div>
                <div class="sm:col-span-12">
                    <button type="submit" class="btn-secondary w-full">Adjust</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-pad">
        <h2 class="text-base font-semibold mb-3">Movement history</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>When</th><th>Type</th><th class="text-right">Δ</th><th class="text-right">Balance after</th><th>By</th><th>Reference / note</th></tr>
                </thead>
                <tbody>
                    @forelse ($movements as $m)
                        <tr class="align-top">
                            <td class="text-xs text-slate-600 whitespace-nowrap">{{ $m->occurred_at?->format('Y-m-d H:i') }}</td>
                            <td><span class="badge {{ $typeChip[$m->type] ?? 'bg-slate-100 text-slate-700' }}">{{ $m->type }}</span></td>
                            <td class="text-right tabular-nums {{ (float) $m->quantity >= 0 ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ ((float) $m->quantity > 0 ? '+' : '') }}{{ rtrim(rtrim(number_format((float) $m->quantity, 3), '0'), '.') }}
                            </td>
                            <td class="text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $m->balance_after, 3), '0'), '.') }}</td>
                            <td class="text-sm text-slate-700">{{ $m->user?->name ?? 'system' }}</td>
                            <td class="text-xs">
                                @if ($m->reference) <div class="font-mono text-slate-600">{{ $m->reference }}</div> @endif
                                @if ($m->note)      <div class="text-slate-700">{{ $m->note }}</div> @endif
                                @if ($m->related_type)
                                    <div class="text-slate-500">→ {{ class_basename($m->related_type) }} #{{ $m->related_id }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500 text-sm">No movements yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $movements->links() }}</div>
    </div>
@endsection
