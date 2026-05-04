@extends('layouts.app')

@section('title', 'InvitePro')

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
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">InvitePro</h1>
            <p class="text-sm text-slate-500">{{ $events->total() }} events · digital invitations & guest management</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('invitepro.packages.index') }}" class="btn-secondary">Packages</a>
            <a href="{{ route('invitepro.events.create') }}" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                New event
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Events</span><span class="kpi-value">{{ $totals['events'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Upcoming</span><span class="kpi-value">{{ $totals['upcoming'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Estimated guests</span><span class="kpi-value">{{ number_format($totals['guests']) }}</span></div>
        <div class="kpi"><span class="kpi-label">Active packages</span><span class="kpi-value">{{ $totals['packages'] }}</span></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Number, name or venue…" class="input">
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
            <label class="text-xs text-slate-500">Type</label>
            <select name="type" class="select">
                <option value="">Any</option>
                @foreach ($types as $val => $label)
                    <option value="{{ $val }}" @selected($filters['type'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-1">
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
            <a href="{{ route('invitepro.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Event</th>
                    <th>Type</th>
                    <th>Brand</th>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Venue</th>
                    <th class="text-right">Guests</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($events as $e)
                    <tr class="cursor-pointer" onclick="window.location='{{ route('invitepro.events.show', $e) }}'">
                        <td class="font-mono text-xs text-slate-700">{{ $e->number }}</td>
                        <td class="font-medium text-slate-800">{{ $e->name }}</td>
                        <td><span class="badge bg-slate-100 text-slate-700">{{ $types[$e->event_type] ?? $e->event_type }}</span></td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $e->brand?->color }}"></span>
                                {{ $e->brand?->name }}
                            </span>
                        </td>
                        <td class="text-slate-700">{{ $e->client?->name }}</td>
                        <td class="text-sm text-slate-600">{{ $e->event_date?->format('M j Y, H:i') }}</td>
                        <td class="text-sm text-slate-600">{{ $e->venue_name }}</td>
                        <td class="text-right tabular-nums">{{ $e->guests_count }} / {{ $e->estimated_guests }}</td>
                        <td><span class="{{ $statusBadge[$e->status] ?? 'badge-draft' }}">{{ $statuses[$e->status] ?? $e->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center text-slate-500 text-sm">No events yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($events as $e)
            <a href="{{ route('invitepro.events.show', $e) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $e->name }}</div>
                    <span class="{{ $statusBadge[$e->status] ?? 'badge-draft' }}">{{ $statuses[$e->status] ?? $e->status }}</span>
                </div>
                <div class="text-xs text-slate-500">{{ $e->number }} · {{ $e->venue_name }}</div>
                <div class="text-xs text-slate-500">{{ $e->event_date?->format('M j Y, H:i') }}</div>
                <div class="mt-2 text-xs">
                    <span class="badge bg-slate-100 text-slate-700">{{ $types[$e->event_type] ?? $e->event_type }}</span>
                    <span class="text-slate-500 ml-2">{{ $e->guests_count }}/{{ $e->estimated_guests }} guests</span>
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No events.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $events->links() }}</div>
@endsection
