@extends('layouts.app')

@section('title', 'Quotations')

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
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Quotations</h1>
            <p class="text-sm text-slate-500">{{ $quotations->total() }} total · proforma & approvals</p>
        </div>
        <a href="{{ route('quotations.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            New quotation
        </a>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Number or client…" class="input">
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
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">Any</option>
                @foreach ($statuses as $val => $label)
                    <option value="{{ $val }}" @selected($filters['status'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('quotations.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Brand</th>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Valid until</th>
                    <th class="text-right">Total</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($quotations as $q)
                    <tr>
                        <td class="font-mono text-xs text-slate-700">{{ $q->number }}</td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $q->brand?->color }}"></span>
                                {{ $q->brand?->name }}
                            </span>
                        </td>
                        <td class="text-slate-700">{{ $q->client?->name ?? '—' }}</td>
                        <td class="text-sm text-slate-600">{{ $q->quotation_date?->format('M j, Y') }}</td>
                        <td class="text-sm text-slate-600">{{ $q->valid_until?->format('M j, Y') }}</td>
                        <td class="text-right tabular-nums">{{ number_format($q->grand_total) }}</td>
                        <td><span class="{{ $statusBadge[$q->status] ?? 'badge-draft' }}">{{ $statuses[$q->status] ?? $q->status }}</span></td>
                        <td class="text-right">
                            <a href="{{ route('quotations.show', $q) }}" class="text-sm text-inteki-700 hover:underline">View</a>
                            <span class="text-slate-300 mx-1">·</span>
                            <a href="{{ route('quotations.edit', $q) }}" class="text-sm text-inteki-700 hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No quotations yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($quotations as $q)
            <a href="{{ route('quotations.show', $q) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium font-mono text-sm text-slate-800">{{ $q->number }}</div>
                    <span class="{{ $statusBadge[$q->status] ?? 'badge-draft' }}">{{ $statuses[$q->status] ?? $q->status }}</span>
                </div>
                <div class="text-sm text-slate-700">{{ $q->client?->name }}</div>
                <div class="text-xs text-slate-500">{{ $q->brand?->name }} · valid until {{ $q->valid_until?->format('M j') }}</div>
                <div class="mt-2 flex items-center justify-between">
                    <span class="text-xs text-slate-500">Total</span>
                    <span class="font-medium tabular-nums">TZS {{ number_format($q->grand_total) }}</span>
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No quotations.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $quotations->links() }}</div>
@endsection
