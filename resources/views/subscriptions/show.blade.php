@extends('layouts.app')

@section('title', $sub->package)

@php
    $statusBadge = [
        'draft'     => 'badge-draft',
        'trial'     => 'badge bg-violet-100 text-violet-700',
        'active'    => 'badge-paid',
        'due_soon'  => 'badge-pending',
        'overdue'   => 'badge-overdue',
        'suspended' => 'badge bg-amber-100 text-amber-800',
        'cancelled' => 'badge-rejected',
        'expired'   => 'badge bg-stone-100 text-stone-700',
    ];
    $daysLeft = $sub->expiry_date ? now()->startOfDay()->diffInDays($sub->expiry_date, false) : null;
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('subscriptions.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $sub->package }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="font-mono">{{ $sub->number }}</span>
                    · <span class="{{ $statusBadge[$sub->status] ?? 'badge-draft' }}">{{ $statuses[$sub->status] ?? $sub->status }}</span>
                    · <span class="badge bg-slate-100 text-slate-700">{{ $products[$sub->product] ?? $sub->product }}</span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('subscriptions.renew', $sub) }}">
                @csrf
                <button type="submit" class="btn-secondary">Renew</button>
            </form>
            <a href="{{ route('subscriptions.edit', $sub) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('subscriptions.destroy', $sub) }}"
                  onsubmit="return confirm('Archive this subscription?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Subscription detail</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">Brand</dt><dd>{{ $sub->brand?->name }}</dd></div>
                <div><dt class="text-slate-500">Client</dt><dd>
                    @if ($sub->client)
                        <a href="{{ route('clients.show', $sub->client) }}" class="text-inteki-700 hover:underline">{{ $sub->client->name }}</a>
                    @else — @endif
                </dd></div>
                <div><dt class="text-slate-500">Product</dt><dd>{{ $products[$sub->product] ?? $sub->product }}</dd></div>
                <div><dt class="text-slate-500">Service</dt><dd>{{ $sub->service?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Cycle</dt><dd>{{ $cycles[$sub->billing_cycle] ?? $sub->billing_cycle }}</dd></div>
                <div><dt class="text-slate-500">Support level</dt><dd>{{ $supportLevels[$sub->support_level] ?? $sub->support_level }}</dd></div>
                <div><dt class="text-slate-500">Start date</dt><dd>{{ $sub->start_date?->format('M j, Y') }}</dd></div>
                <div><dt class="text-slate-500">Expiry date</dt><dd class="{{ $sub->expiry_date?->isPast() ? 'text-red-700 font-medium' : '' }}">
                    {{ $sub->expiry_date?->format('M j, Y') }}
                    @if ($daysLeft !== null)
                        @if ($daysLeft >= 0) · {{ $daysLeft }} days left @else · {{ abs($daysLeft) }} days overdue @endif
                    @endif
                </dd></div>
                <div><dt class="text-slate-500">Users allowed</dt><dd class="tabular-nums">{{ $sub->users_allowed }}</dd></div>
                <div><dt class="text-slate-500">Branches allowed</dt><dd class="tabular-nums">{{ $sub->branches_allowed }}</dd></div>
            </dl>
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Pricing</h2>
                <dl class="text-sm space-y-1">
                    <div class="flex justify-between"><dt class="text-slate-500">Setup fee</dt><dd class="tabular-nums">{{ number_format($sub->setup_fee, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ ucfirst($sub->billing_cycle) }} fee</dt><dd class="tabular-nums">{{ number_format($sub->subscription_fee, 2) }}</dd></div>
                    <div class="flex justify-between pt-2 mt-1 border-t border-surface-border font-semibold">
                        <dt>First-period total</dt><dd class="tabular-nums">{{ number_format($sub->setup_fee + $sub->subscription_fee, 2) }}</dd>
                    </div>
                </dl>
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-2">Audit</h2>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>Created {{ $sub->created_at?->diffForHumans() }}</li>
                    <li>Updated {{ $sub->updated_at?->diffForHumans() }}</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
