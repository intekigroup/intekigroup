@extends('layouts.app')

@section('title', 'Bank reconciliation')

@php
    $statusChip = [
        'unmatched' => 'bg-amber-50 text-amber-700',
        'matched'   => 'bg-emerald-50 text-emerald-700',
        'ignored'   => 'bg-slate-100 text-slate-600',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Bank reconciliation</h1>
            <p class="text-sm text-slate-500">Upload a bank statement CSV; we'll fuzzy-match each line against unreconciled payments.</p>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Unmatched lines</div><div class="text-lg font-semibold text-amber-700">{{ $kpis['unmatched'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Matched lines</div><div class="text-lg font-semibold text-emerald-700">{{ $kpis['matched'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Ignored lines</div><div class="text-lg font-semibold">{{ $kpis['ignored'] }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Payments not reconciled</div><div class="text-lg font-semibold">{{ $kpis['unrecon_payments'] }}</div></div>
    </div>

    <div class="card card-pad mb-4">
        <h2 class="text-base font-semibold mb-3">Upload statement CSV</h2>
        <form method="POST" action="{{ route('reconciliation.upload') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            @csrf
            <div class="sm:col-span-5">
                <label class="text-xs text-slate-500">CSV file *</label>
                <input type="file" name="csv" accept=".csv,text/csv" required class="input">
            </div>
            <div class="sm:col-span-4">
                <label class="text-xs text-slate-500">Brand (optional)</label>
                <select name="brand_id" class="select">
                    <option value="">— Unattributed —</option>
                    @foreach ($brands as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="btn-primary w-full">Import & match</button>
            </div>
            <div class="sm:col-span-12 text-xs text-slate-500">
                Auto-detects columns: <span class="font-mono">date / amount / credit / debit / balance / reference / description</span>. Duplicates are skipped via row hash.
            </div>
        </form>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="unmatched" @selected($filters['status'] === 'unmatched')>Unmatched (queue)</option>
                <option value="matched"   @selected($filters['status'] === 'matched')>Matched</option>
                <option value="ignored"   @selected($filters['status'] === 'ignored')>Ignored</option>
                <option value="" @selected(! $filters['status'])>All</option>
            </select>
        </div>
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Brand</label>
            <select name="brand_id" class="select">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brandId'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
        </div>
    </form>

    @forelse ($lines as $line)
        <div class="card card-pad mb-3">
            <div class="flex items-start justify-between flex-wrap gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="badge {{ $statusChip[$line->status] ?? '' }}">{{ ucfirst($line->status) }}</span>
                        <span class="badge bg-slate-50 text-slate-700">{{ ucfirst($line->direction) }}</span>
                        @if ($line->brand)
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $line->brand->color }}"></span>
                                {{ $line->brand->name }}
                            </span>
                        @endif
                    </div>
                    <div class="text-base font-semibold tabular-nums">TZS {{ number_format((float) $line->amount, 2) }}</div>
                    <div class="text-xs text-slate-500">{{ $line->statement_date?->format('Y-m-d') }} · ref <span class="font-mono">{{ $line->reference ?? '—' }}</span></div>
                    @if ($line->description)
                        <div class="text-xs text-slate-600 mt-1 max-w-2xl">{{ \Illuminate\Support\Str::limit($line->description, 200) }}</div>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    @if ($line->status === 'matched')
                        <a href="{{ route('payments.show', $line->matched_payment_id) }}" class="text-sm text-inteki-700 hover:underline">View payment {{ $line->matchedPayment?->number }}</a>
                        <form method="POST" action="{{ route('reconciliation.unmatch', $line) }}" onsubmit="return confirm('Unmatch this line?');">
                            @csrf @method('PUT')
                            <button type="submit" class="btn-secondary !h-8 text-amber-700">Unmatch</button>
                        </form>
                    @elseif ($line->status === 'unmatched')
                        <form method="POST" action="{{ route('reconciliation.ignore', $line) }}" onsubmit="return confirm('Mark as ignored? Useful for fees/non-customer transactions.');">
                            @csrf @method('PUT')
                            <button type="submit" class="btn-secondary !h-8">Ignore</button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($line->status === 'unmatched' && ! empty($suggestions[$line->id]))
                <div class="mt-3 pt-3 border-t border-surface-border">
                    <div class="text-xs uppercase tracking-wide text-slate-500 mb-2">Suggested matches</div>
                    <ul class="space-y-2">
                        @foreach ($suggestions[$line->id] as $s)
                            @php $p = $s['payment']; @endphp
                            <li class="flex items-start justify-between gap-3 rounded border border-surface-border p-2">
                                <div class="text-sm">
                                    <div class="font-medium text-slate-800">
                                        <a href="{{ route('payments.show', $p) }}" class="text-inteki-700 hover:underline font-mono">{{ $p->number }}</a>
                                        · TZS {{ number_format((float) $p->amount, 2) }}
                                        · {{ $p->payment_date->format('Y-m-d') }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        {{ $p->client?->name }} · {{ $p->invoice?->number }} · method {{ $p->method }}@if ($p->reference) · ref <span class="font-mono">{{ $p->reference }}</span>@endif
                                    </div>
                                    <div class="text-xs text-emerald-700 mt-0.5">Score {{ $s['score'] }} · {{ implode(', ', $s['reasons']) }}</div>
                                </div>
                                <form method="POST" action="{{ route('reconciliation.confirm', $line) }}">
                                    @csrf
                                    <input type="hidden" name="payment_id" value="{{ $p->id }}">
                                    <button type="submit" class="btn-primary !h-9">Confirm match</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @elseif ($line->status === 'unmatched' && $line->direction === 'in')
                <div class="mt-3 pt-3 border-t border-surface-border text-xs text-slate-500">
                    No candidate payments found within ±{{ \App\Services\ReconciliationService::DATE_WINDOW_DAYS }} days and ±{{ number_format(\App\Services\ReconciliationService::AMOUNT_TOLERANCE, 2) }} TZS.
                </div>
            @endif
        </div>
    @empty
        <div class="card card-pad text-center text-sm text-slate-500">No statement lines match the filters.</div>
    @endforelse

    <div class="mt-4">{{ $lines->links() }}</div>
@endsection
