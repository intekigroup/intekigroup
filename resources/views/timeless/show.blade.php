@extends('layouts.app')

@section('title', $project->title)

@php
    $statusBadge = [
        'new_inquiry'        => 'badge bg-sky-100 text-sky-800',
        'quotation_sent'     => 'badge bg-blue-100 text-blue-700',
        'booked'             => 'badge-approved',
        'pre_production'     => 'badge bg-violet-100 text-violet-700',
        'shooting_scheduled' => 'badge bg-cyan-100 text-cyan-800',
        'shooting_completed' => 'badge bg-amber-100 text-amber-800',
        'editing'            => 'badge bg-indigo-100 text-indigo-700',
        'client_review'      => 'badge-pending',
        'revision'           => 'badge bg-orange-100 text-orange-700',
        'delivered'          => 'badge-paid',
        'closed'             => 'badge bg-emerald-100 text-emerald-800',
        'cancelled'          => 'badge-rejected',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('timeless.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $project->title }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="font-mono">{{ $project->number }}</span>
                    · <span class="{{ $statusBadge[$project->status] ?? 'badge-draft' }}">{{ $statuses[$project->status] ?? $project->status }}</span>
                    · <span class="badge bg-slate-100 text-slate-700">{{ $types[$project->project_type] ?? $project->project_type }}</span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('timeless.edit', $project) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('timeless.destroy', $project) }}"
                  onsubmit="return confirm('Archive this video project?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Project detail</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">Brand</dt><dd>{{ $project->brand?->name }}</dd></div>
                <div><dt class="text-slate-500">Client</dt><dd>
                    @if ($project->client)
                        <a href="{{ route('clients.show', $project->client) }}" class="text-inteki-700 hover:underline">{{ $project->client->name }}</a>
                    @else — @endif
                </dd></div>
                <div><dt class="text-slate-500">Package</dt><dd>{{ $project->package ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Delivery format</dt><dd>{{ $formats[$project->delivery_format] ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Shoot date</dt><dd>{{ $project->shoot_date?->format('l, M j Y · H:i') ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Editing deadline</dt><dd>{{ $project->editing_deadline?->format('M j, Y') ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Location</dt><dd>{{ $project->location ?? '—' }}</dd></div>
            </dl>
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Crew assigned</h2>
                @if (! empty($project->crew_assigned))
                    <ul class="text-sm text-slate-700 space-y-1">
                        @foreach ($project->crew_assigned as $member)
                            <li>👤 {{ $member }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-slate-500">No crew assigned yet.</p>
                @endif
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Equipment needed</h2>
                @if (! empty($project->equipment_needed))
                    <ul class="text-sm text-slate-700 space-y-1">
                        @foreach ($project->equipment_needed as $item)
                            <li>🎥 {{ $item }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-slate-500">No equipment list yet.</p>
                @endif
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-2">Audit</h2>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>Created {{ $project->created_at?->diffForHumans() }}</li>
                    <li>Updated {{ $project->updated_at?->diffForHumans() }}</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
