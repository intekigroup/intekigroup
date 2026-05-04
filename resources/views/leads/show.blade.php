@extends('layouts.app')

@section('title', $lead->name)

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
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('leads.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $lead->name }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="font-mono">{{ $lead->lead_code }}</span>
                    · <span class="{{ $statusBadge[$lead->status] ?? 'badge-draft' }}">{{ $statuses[$lead->status] ?? $lead->status }}</span>
                    · {{ ucfirst($lead->priority) }} priority
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @can('quotation.create')
                @if (! in_array($lead->status, ['won','lost','converted']))
                    <a href="{{ route('quotations.create', ['from_lead' => $lead->id]) }}" class="btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                        Convert to quotation
                    </a>
                @endif
            @endcan
            <a href="{{ route('leads.edit', $lead) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('leads.destroy', $lead) }}"
                  onsubmit="return confirm('Archive this lead?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Lead profile</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">Brand</dt><dd class="text-slate-800">{{ $lead->brand?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Source</dt><dd class="text-slate-800">{{ $lead->source ? ucfirst($lead->source) : '—' }}</dd></div>
                <div><dt class="text-slate-500">Phone</dt><dd class="text-slate-800">{{ $lead->phone }}</dd></div>
                <div><dt class="text-slate-500">WhatsApp</dt><dd class="text-slate-800">{{ $lead->whatsapp ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd class="text-slate-800">{{ $lead->email ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Service</dt><dd class="text-slate-800">{{ $lead->service?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Linked client</dt><dd class="text-slate-800">{{ $lead->client?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Assigned to</dt><dd class="text-slate-800">{{ $lead->assignedUser?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Estimated budget</dt><dd class="text-slate-800 tabular-nums">TZS {{ number_format($lead->estimated_budget) }}</dd></div>
                <div><dt class="text-slate-500">Next follow-up</dt><dd class="text-slate-800">{{ $lead->next_followup_at?->format('M j Y, H:i') ?? '—' }}</dd></div>
                @if ($lead->notes)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Notes</dt><dd class="text-slate-800 whitespace-pre-wrap">{{ $lead->notes }}</dd></div>
                @endif
                @if ($lead->lost_reason)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Lost reason</dt><dd class="text-red-700 whitespace-pre-wrap">{{ $lead->lost_reason }}</dd></div>
                @endif
            </dl>
        </div>

        <div class="space-y-4">
            @include('partials.inline-actions', [
                'inlineSubject'   => $lead,
                'inlineTitle'     => 'lead ' . ($lead->lead_code ?? ('#' . $lead->id)),
                'inlineBrandId'   => $lead->brand_id,
                'inlineClientId'  => $lead->client_id,
                'inlineRecipient' => $lead->whatsapp ?: $lead->phone,
            ])

            @if ($lead->client)
                <div class="card card-pad">
                    <h2 class="text-base font-semibold mb-3">Linked records</h2>
                    <a href="{{ route('clients.show', $lead->client) }}" class="btn-secondary w-full">Open client profile</a>
                </div>
            @endif

            @include('partials.recent-activity', ['activitySubject' => $lead])
        </div>
    </div>
@endsection
