@extends('layouts.app')

@section('title', $item->exists ? 'Edit ' . $item->name : 'New stock item')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('stock.index') }}" class="ico-btn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $item->exists ? 'Edit stock item' : 'New stock item' }}</h1>
            <p class="text-sm text-slate-500">{{ $item->exists ? $item->name : 'Track a printing material or consumable' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $item->exists ? route('stock.update', $item) : route('stock.store') }}"
          class="space-y-5">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Identity</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Name *</label>
                    <input type="text" name="name" value="{{ old('name', $item->name) }}" class="input" required autofocus placeholder="e.g. SAV vinyl gloss white 1.27m roll">
                </div>
                <div>
                    <label class="text-sm text-slate-600">SKU</label>
                    <input type="text" name="sku" value="{{ old('sku', $item->sku) }}" class="input font-mono">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Category</label>
                    <select name="category" class="select">
                        <option value="">— None —</option>
                        @foreach ($categories as $k => $v)
                            <option value="{{ $k }}" @selected(old('category', $item->category) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand</label>
                    <select name="brand_id" class="select">
                        <option value="">— Shared —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $item->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Default supplier</label>
                    <select name="supplier_id" class="select">
                        <option value="">— None —</option>
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}" @selected(old('supplier_id', $item->supplier_id) == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Unit *</label>
                    <select name="unit" class="select" required>
                        @foreach ($units as $u)
                            <option value="{{ $u }}" @selected(old('unit', $item->unit ?? 'pcs') === $u)>{{ $u }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Cost / unit (TZS)</label>
                    <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $item->cost_price ?? 0) }}" class="input font-mono">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Reorder threshold</label>
                    <input type="number" step="0.001" min="0" name="reorder_threshold" value="{{ old('reorder_threshold', $item->reorder_threshold ?? 0) }}" class="input font-mono">
                    <p class="text-xs text-slate-500 mt-1">Item is flagged "Low stock" when on-hand drops to this level.</p>
                </div>
                <div class="flex items-center pt-2 sm:col-span-2">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
                        <span class="text-sm text-slate-700">Active (selectable in printing-job materials)</span>
                    </label>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Notes</label>
                    <textarea name="notes" class="input textarea" rows="2">{{ old('notes', $item->notes) }}</textarea>
                </div>
            </div>
        </div>

        @if (! $item->exists)
            <div class="card card-pad text-xs text-slate-600">
                Tip: a new item starts at <strong>0 on hand</strong>. After saving, use the "Receive stock" form to add quantity from a supplier delivery.
            </div>
        @endif

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('stock.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $item->exists ? 'Save changes' : 'Create item' }}</button>
        </div>
    </form>
@endsection
