@extends('layouts.app')

@section('title', 'Projects')

@php
    $statusBadge = [
        'draft'         => 'badge-draft',
        'requirements'  => 'badge bg-violet-100 text-violet-700',
        'proposal'      => 'badge bg-blue-100 text-blue-700',
        'approved'      => 'badge-approved',
        'in_progress'   => 'badge bg-sky-100 text-sky-800',
        'client_review' => 'badge bg-amber-100 text-amber-800',
        'revision'      => 'badge-pending',
        'completed'     => 'badge-paid',
        'delivered'     => 'badge bg-emerald-100 text-emerald-800',
        'closed'        => 'badge-info',
        'cancelled'     => 'badge-rejected',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Projects</h1>
            <p class="text-sm text-slate-500">{{ $projects->total() }} total · delivery pipeline</p>
        </div>
        <a href="{{ route('projects.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            New project
        </a>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Records</span><span class="kpi-value">{{ $totals['count'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Active</span><span class="kpi-value">{{ $totals['open'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Overdue</span><span class="kpi-value text-red-700">{{ $totals['overdue'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Total budget</span><span class="kpi-value">TZS {{ number_format($totals['budget']) }}</span></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Number or name…" class="input">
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
            <a href="{{ route('projects.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Name</th>
                    <th>Brand</th>
                    <th>Client</th>
                    <th>Manager</th>
                    <th>Type</th>
                    <th>Deadline</th>
                    <th>Progress</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($projects as $p)
                    <tr class="cursor-pointer" onclick="window.location='{{ route('projects.show', $p) }}'">
                        <td class="font-mono text-xs text-slate-700">{{ $p->number }}</td>
                        <td>
                            <div class="font-medium text-slate-800">{{ $p->name }}</div>
                            <div class="text-xs text-slate-500 tabular-nums">TZS {{ number_format($p->budget) }}</div>
                        </td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $p->brand?->color }}"></span>
                                {{ $p->brand?->name }}
                            </span>
                        </td>
                        <td class="text-slate-700">{{ $p->client?->name }}</td>
                        <td class="text-sm text-slate-600">{{ $p->manager?->name ?? '—' }}</td>
                        <td><span class="badge bg-slate-100 text-slate-700">{{ $types[$p->project_type] ?? $p->project_type }}</span></td>
                        <td class="text-sm {{ $p->deadline && $p->deadline->isPast() && ! in_array($p->status, ['delivered','closed','cancelled']) ? 'text-red-700 font-medium' : 'text-slate-600' }}">
                            {{ $p->deadline?->format('M j, Y') ?? '—' }}
                        </td>
                        <td class="w-32">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full bg-inteki-500" style="width:{{ $p->progress }}%"></div>
                                </div>
                                <span class="text-xs text-slate-600 tabular-nums w-9 text-right">{{ $p->progress }}%</span>
                            </div>
                        </td>
                        <td><span class="{{ $statusBadge[$p->status] ?? 'badge-draft' }}">{{ $statuses[$p->status] ?? $p->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center text-slate-500 text-sm">No projects yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($projects as $p)
            <a href="{{ route('projects.show', $p) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $p->name }}</div>
                    <span class="{{ $statusBadge[$p->status] ?? 'badge-draft' }}">{{ $statuses[$p->status] ?? $p->status }}</span>
                </div>
                <div class="text-xs text-slate-500">{{ $p->number }} · {{ $p->brand?->name }} · {{ $p->client?->name }}</div>
                <div class="mt-2 flex items-center gap-2">
                    <div class="flex-1 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full bg-inteki-500" style="width:{{ $p->progress }}%"></div>
                    </div>
                    <span class="text-xs text-slate-600 tabular-nums">{{ $p->progress }}%</span>
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No projects.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $projects->links() }}</div>
@endsection
