@extends('layouts.app')

@section('title', 'Leads')

@php
    $statusBadge = [
        'new'              => 'badge bg-sky-100 text-sky-800',
        'contacted'        => 'badge bg-indigo-100 text-indigo-700',
        'requirements'     => 'badge bg-violet-100 text-violet-700',
        'quotation_needed' => 'badge-pending',
        'quotation_sent'   => 'badge bg-blue-100 text-blue-700',
        'negotiation'      => 'badge bg-amber-100 text-amber-800',
        'won'              => 'badge-paid',
        'lost'             => 'badge bg-red-100 text-red-700',
        'dormant'          => 'badge-draft',
        'converted'        => 'badge-approved',
    ];
    $priorityBadge = [
        'low'    => 'badge bg-slate-100 text-slate-700',
        'normal' => 'badge bg-slate-100 text-slate-700',
        'high'   => 'badge bg-amber-100 text-amber-800',
        'urgent' => 'badge bg-red-100 text-red-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Leads</h1>
            <p class="text-sm text-slate-500">{{ $leads->total() }} total · sales pipeline</p>
        </div>
        <a href="{{ route('leads.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            New lead
        </a>
    </div>

    {{-- Pipeline strip --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-2 mb-5">
        @foreach (['new','contacted','quotation_sent','negotiation','won'] as $s)
            <a href="{{ route('leads.index', ['status' => $s]) }}"
               class="card card-pad hover:bg-slate-50 transition">
                <div class="text-xs uppercase tracking-wider text-slate-500">{{ $statuses[$s] }}</div>
                <div class="text-2xl font-semibold text-slate-900">{{ $statusCounts[$s] ?? 0 }}</div>
            </a>
        @endforeach
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name, phone, email, code…" class="input">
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
        <div class="sm:col-span-1">
            <label class="text-xs text-slate-500">Priority</label>
            <select name="priority" class="select">
                <option value="">Any</option>
                @foreach (['low','normal','high','urgent'] as $p)
                    <option value="{{ $p }}" @selected($filters['priority'] === $p)>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('leads.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    {{-- Desktop table --}}
    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Brand</th>
                    <th>Phone</th>
                    <th class="text-right">Budget</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Follow-up</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($leads as $l)
                    <tr>
                        <td class="font-mono text-xs text-slate-600">{{ $l->lead_code }}</td>
                        <td>
                            <div class="font-medium text-slate-800">{{ $l->name }}</div>
                            @if ($l->client) <div class="text-xs text-slate-500">{{ $l->client->name }}</div> @endif
                        </td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $l->brand?->color }}"></span>
                                {{ $l->brand?->name ?? '—' }}
                            </span>
                        </td>
                        <td class="text-slate-700">{{ $l->phone }}</td>
                        <td class="text-right tabular-nums">{{ $l->estimated_budget > 0 ? number_format($l->estimated_budget) : '—' }}</td>
                        <td><span class="{{ $priorityBadge[$l->priority] ?? 'badge-draft' }}">{{ ucfirst($l->priority) }}</span></td>
                        <td><span class="{{ $statusBadge[$l->status] ?? 'badge-draft' }}">{{ $statuses[$l->status] ?? $l->status }}</span></td>
                        <td class="text-sm text-slate-600">{{ $l->next_followup_at?->format('M j, H:i') ?? '—' }}</td>
                        <td class="text-right">
                            <a href="{{ route('leads.show', $l) }}" class="text-sm text-inteki-700 hover:underline">View</a>
                            <span class="text-slate-300 mx-1">·</span>
                            <a href="{{ route('leads.edit', $l) }}" class="text-sm text-inteki-700 hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center text-slate-500 text-sm">No leads match the current filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile cards --}}
    <div class="md:hidden space-y-2">
        @forelse ($leads as $l)
            <a href="{{ route('leads.show', $l) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $l->name }}</div>
                    <span class="{{ $statusBadge[$l->status] ?? 'badge-draft' }}">{{ $statuses[$l->status] ?? $l->status }}</span>
                </div>
                <div class="text-sm text-slate-700">{{ $l->phone }}</div>
                <div class="text-xs text-slate-500 mt-1">
                    {{ $l->lead_code }} · {{ $l->brand?->name }}
                    @if ($l->next_followup_at) · ⏰ {{ $l->next_followup_at->format('M j, H:i') }} @endif
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No leads.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $leads->links() }}</div>
@endsection
