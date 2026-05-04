@extends('layouts.app')

@section('title', $activity->number)

@php
    $statusBadge = [
        'draft'     => 'badge-draft',
        'submitted' => 'badge-pending',
        'reviewed'  => 'badge bg-blue-100 text-blue-700',
        'approved'  => 'badge-paid',
        'returned'  => 'badge bg-amber-100 text-amber-800',
        'rejected'  => 'badge bg-red-100 text-red-700',
        'locked'    => 'badge bg-stone-100 text-stone-700',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('activities.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl font-mono">{{ $activity->number }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="{{ $statusBadge[$activity->status] ?? 'badge-draft' }}">{{ $statuses[$activity->status] ?? $activity->status }}</span>
                    · <span class="badge bg-slate-100 text-slate-700">{{ $types[$activity->activity_type] ?? $activity->activity_type }}</span>
                    · {{ $activity->activity_date?->format('M j, Y') }}
                    @if ($activity->support_needed) · <span class="text-red-700">⚠ support requested</span> @endif
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @if (! in_array($activity->status, ['approved','locked']))
                <a href="{{ route('activities.edit', $activity) }}" class="btn-secondary">Edit</a>
                <form method="POST" action="{{ route('activities.destroy', $activity) }}" onsubmit="return confirm('Delete this activity?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-danger">Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Work log</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">Staff</dt><dd>{{ $activity->staff?->full_name ?? '—' }}@if ($activity->staff) · <span class="text-xs text-slate-500">{{ $activity->staff->position }}</span>@endif</dd></div>
                <div><dt class="text-slate-500">Brand</dt><dd>{{ $activity->brand?->name }}</dd></div>
                <div><dt class="text-slate-500">Logged by</dt><dd>{{ $activity->user?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Hours</dt><dd class="tabular-nums">{{ rtrim(rtrim(number_format($activity->hours_logged, 2), '0'), '.') }}h{{ $activity->start_time ? ' · ' . $activity->start_time . '–' . $activity->end_time : '' }}</dd></div>
                <div><dt class="text-slate-500">Location</dt><dd>{{ ucfirst($activity->work_location) }}</dd></div>
                <div><dt class="text-slate-500">Submitted</dt><dd>{{ $activity->submitted_at?->format('M j Y, H:i') ?? '—' }}</dd></div>
            </dl>

            <div class="pt-2 border-t border-surface-border">
                <h3 class="text-xs uppercase tracking-wider text-slate-500 mb-1">Summary</h3>
                <p class="text-sm text-slate-700 whitespace-pre-wrap">{{ $activity->summary }}</p>
            </div>

            @if ($activity->output)
                <div class="pt-2 border-t border-surface-border">
                    <h3 class="text-xs uppercase tracking-wider text-slate-500 mb-1">Output</h3>
                    <p class="text-sm text-slate-700 whitespace-pre-wrap">{{ $activity->output }}</p>
                </div>
            @endif
            @if ($activity->challenges)
                <div class="pt-2 border-t border-surface-border">
                    <h3 class="text-xs uppercase tracking-wider text-slate-500 mb-1">Challenges</h3>
                    <p class="text-sm text-slate-700 whitespace-pre-wrap">{{ $activity->challenges }}</p>
                </div>
            @endif
            @if ($activity->next_action)
                <div class="pt-2 border-t border-surface-border">
                    <h3 class="text-xs uppercase tracking-wider text-slate-500 mb-1">Next action</h3>
                    <p class="text-sm text-slate-700 whitespace-pre-wrap">{{ $activity->next_action }}</p>
                </div>
            @endif
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Review</h2>
                @if (in_array($activity->status, ['submitted','reviewed']))
                    <form method="POST" action="{{ route('activities.review', $activity) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="text-sm text-slate-600">Decision *</label>
                            <select name="decision" class="select" required>
                                <option value="approved">Approve</option>
                                <option value="returned">Return for revision</option>
                                <option value="rejected">Reject</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm text-slate-600">Performance rating (1–5)</label>
                            <input type="number" min="1" max="5" name="performance_rating" class="input">
                        </div>
                        <div>
                            <label class="text-sm text-slate-600">Comment</label>
                            <textarea name="review_comment" class="input textarea" rows="3"></textarea>
                        </div>
                        <button type="submit" class="btn-primary w-full">Submit review</button>
                    </form>
                @elseif ($activity->reviewedBy)
                    <dl class="text-sm space-y-1">
                        <div class="flex justify-between"><dt class="text-slate-500">Reviewer</dt><dd>{{ $activity->reviewedBy->name }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Reviewed</dt><dd>{{ $activity->reviewed_at?->format('M j Y, H:i') }}</dd></div>
                        @if ($activity->performance_rating)
                            <div class="flex justify-between"><dt class="text-slate-500">Rating</dt><dd>{{ str_repeat('★', $activity->performance_rating) }}{{ str_repeat('☆', 5 - $activity->performance_rating) }}</dd></div>
                        @endif
                        @if ($activity->review_comment)
                            <div class="pt-2 border-t border-surface-border">
                                <dt class="text-slate-500 text-xs">Comment</dt>
                                <dd class="whitespace-pre-wrap">{{ $activity->review_comment }}</dd>
                            </div>
                        @endif
                    </dl>
                @else
                    <p class="text-sm text-slate-500">Activity is in <span class="font-medium">{{ $statuses[$activity->status] ?? $activity->status }}</span> — submit it before review.</p>
                @endif
            </div>

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-2">Audit</h2>
                <ul class="text-sm text-slate-700 space-y-1">
                    <li>Created {{ $activity->created_at?->diffForHumans() }}</li>
                    <li>Updated {{ $activity->updated_at?->diffForHumans() }}</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
