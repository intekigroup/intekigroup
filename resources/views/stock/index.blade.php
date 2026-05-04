@extends('layouts.app')

@section('title', 'Stock')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Stock</h1>
            <p class="text-sm text-slate-500">{{ $items->total() }} items · printing materials and consumables</p>
        </div>
        @can('printing.create')
            <a href="{{ route('stock.create') }}" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                New stock item
            </a>
        @endcan
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Items tracked</div><div class="text-lg font-semibold">{{ $kpis['total_items'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Low stock</div><div class="text-lg font-semibold text-amber-700">{{ $kpis['low_stock'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">On-hand value (TZS)</div><div class="text-lg font-semibold">{{ number_format((float) $kpis['total_value'], 0) }}</div></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name or SKU…" class="input">
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Brand</label>
            <select name="brand_id" class="select">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brandId'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Category</label>
            <select name="category" class="select">
                <option value="">Any</option>
                @foreach ($categories as $k => $v)
                    <option value="{{ $k }}" @selected($filters['cat'] === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
        </div>
        <div class="sm:col-span-12">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="low" value="1" @checked($filters['low'])>
                Show low-stock only
            </label>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Item</th><th>SKU</th><th>Brand</th><th>Category</th>
                    <th class="text-right">On hand</th><th class="text-right">Reorder at</th>
                    <th class="text-right">Cost</th><th class="text-right">Value</th>
                    <th>Status</th><th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $i)
                    @php $low = $i->isLowStock(); @endphp
                    <tr>
                        <td>
                            <a href="{{ route('stock.show', $i) }}" class="font-medium text-slate-800 hover:underline">{{ $i->name }}</a>
                            @if ($i->supplier)
                                <div class="text-xs text-slate-500">{{ $i->supplier->name }}</div>
                            @endif
                        </td>
                        <td class="font-mono text-xs text-slate-600">{{ $i->sku ?? '—' }}</td>
                        <td>
                            @if ($i->brand)
                                <span class="badge bg-slate-50 text-slate-700">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $i->brand->color }}"></span>
                                    {{ $i->brand->name }}
                                </span>
                            @else <span class="text-slate-400">—</span> @endif
                        </td>
                        <td class="text-slate-700">{{ $categories[$i->category] ?? ($i->category ?? '—') }}</td>
                        <td class="text-right tabular-nums {{ $low ? 'text-amber-700 font-medium' : '' }}">{{ rtrim(rtrim(number_format((float) $i->on_hand, 3), '0'), '.') }} {{ $i->unit }}</td>
                        <td class="text-right tabular-nums text-slate-500">{{ rtrim(rtrim(number_format((float) $i->reorder_threshold, 3), '0'), '.') }}</td>
                        <td class="text-right tabular-nums">{{ number_format((float) $i->cost_price, 2) }}</td>
                        <td class="text-right tabular-nums">{{ number_format((float) $i->on_hand * (float) $i->cost_price, 2) }}</td>
                        <td>
                            @if (! $i->is_active)
                                <span class="badge bg-slate-100 text-slate-600">Inactive</span>
                            @elseif ($low)
                                <span class="badge bg-amber-50 text-amber-700">Low stock</span>
                            @else
                                <span class="badge bg-emerald-50 text-emerald-700">OK</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ route('stock.show', $i) }}" class="text-sm text-inteki-700 hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-10 text-center text-slate-500 text-sm">No stock items match the filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($items as $i)
            @php $low = $i->isLowStock(); @endphp
            <a href="{{ route('stock.show', $i) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $i->name }}</div>
                    @if ($low) <span class="badge bg-amber-50 text-amber-700">Low stock</span> @endif
                </div>
                <div class="text-sm text-slate-700">{{ rtrim(rtrim(number_format((float) $i->on_hand, 3), '0'), '.') }} {{ $i->unit }} · cost {{ number_format((float) $i->cost_price, 0) }}</div>
                <div class="text-xs text-slate-500">{{ $i->brand?->name }} · {{ $categories[$i->category] ?? '—' }}</div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No stock items match the filters.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $items->links() }}</div>
@endsection
