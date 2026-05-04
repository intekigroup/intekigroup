@extends('layouts.app')

@section('title', $project->name)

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
    $overdue = $project->deadline && $project->deadline->isPast() && ! in_array($project->status, ['delivered','closed','cancelled']);
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('projects.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $project->name }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="font-mono">{{ $project->number }}</span>
                    · <span class="{{ $statusBadge[$project->status] ?? 'badge-draft' }}">{{ $statuses[$project->status] ?? $project->status }}</span>
                    · <span class="badge bg-slate-100 text-slate-700">{{ $types[$project->project_type] ?? $project->project_type }}</span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('projects.edit', $project) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('projects.destroy', $project) }}"
                  onsubmit="return confirm('Archive this project?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Overview</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">Brand</dt><dd>{{ $project->brand?->name }}</dd></div>
                <div><dt class="text-slate-500">Client</dt><dd>
                    @if ($project->client)
                        <a href="{{ route('clients.show', $project->client) }}" class="text-inteki-700 hover:underline">{{ $project->client->name }}</a>
                    @else — @endif
                </dd></div>
                <div><dt class="text-slate-500">Manager</dt><dd>{{ $project->manager?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Type</dt><dd>{{ $types[$project->project_type] ?? $project->project_type }}</dd></div>
                <div><dt class="text-slate-500">Start date</dt><dd>{{ $project->start_date?->format('M j, Y') ?? '—' }}</dd></div>
                <div>
                    <dt class="text-slate-500">Deadline</dt>
                    <dd class="{{ $overdue ? 'text-red-700 font-medium' : '' }}">
                        {{ $project->deadline?->format('M j, Y') ?? '—' }}
                        @if ($overdue) · overdue @endif
                    </dd>
                </div>
                @if ($project->description)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Description</dt><dd class="whitespace-pre-wrap">{{ $project->description }}</dd></div>
                @endif
            </dl>
        </div>

        <div class="space-y-4">
            @include('partials.inline-actions', [
                'inlineSubject'   => $project,
                'inlineTitle'     => 'project ' . $project->number,
                'inlineBrandId'   => $project->brand_id,
                'inlineClientId'  => $project->client_id,
                'inlineRecipient' => $project->client?->whatsapp ?: $project->client?->phone,
            ])

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Progress</h2>
                <div class="flex items-center gap-3">
                    <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full bg-inteki-500" style="width:{{ $project->progress }}%"></div>
                    </div>
                    <span class="text-lg font-semibold tabular-nums text-slate-800">{{ $project->progress }}%</span>
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Budget</h2>
                <div class="text-2xl font-semibold tabular-nums text-slate-900">TZS {{ number_format($project->budget) }}</div>
                <p class="text-xs text-slate-500 mt-1">Linked invoices and expenses will roll up here once the polymorphic allocation is enabled.</p>
            </div>

            @include('partials.activity-stream', ['streamSubject' => $project])
        </div>
    </div>
@endsection
