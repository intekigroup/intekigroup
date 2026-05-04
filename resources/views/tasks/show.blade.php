@extends('layouts.app')

@section('title', $task->title)

@php
    $statusChip = [
        'todo'             => 'bg-slate-100 text-slate-700',
        'in_progress'      => 'bg-sky-50 text-sky-700',
        'waiting_client'   => 'bg-amber-50 text-amber-700',
        'waiting_approval' => 'bg-violet-50 text-violet-700',
        'completed'        => 'bg-emerald-50 text-emerald-700',
        'cancelled'        => 'bg-slate-100 text-slate-500',
    ];
    $priorityChip = [
        'low'    => 'bg-slate-100 text-slate-600',
        'normal' => 'bg-sky-50 text-sky-700',
        'high'   => 'bg-amber-50 text-amber-700',
        'urgent' => 'bg-red-50 text-red-700',
    ];
    $checklist = is_array($task->checklist) ? $task->checklist : [];
    $done = collect($checklist)->where('done', true)->count();
    $total = count($checklist);
    $overdue = $task->due_date && $task->due_date->lt(now()->startOfDay()) && ! in_array($task->status, ['completed','cancelled']);
@endphp

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('tasks.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl">{{ $task->title }}</h1>
            <p class="text-sm text-slate-500">
                {{ $task->brand?->name ?? 'No brand' }}
                · created by {{ $task->createdBy?->name ?? '—' }}
                · {{ $task->created_at?->format('Y-m-d H:i') }}
            </p>
        </div>
        <span class="badge {{ $statusChip[$task->status] ?? '' }}">{{ $statuses[$task->status] ?? $task->status }}</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            <div class="card card-pad">
                <div class="text-xs uppercase tracking-wide text-slate-500 mb-1">Description</div>
                <div class="text-sm text-slate-800 whitespace-pre-wrap">{{ $task->description ?: '—' }}</div>
            </div>

            @if ($total > 0)
                <div class="card card-pad space-y-2">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold">Checklist</h2>
                        <span class="text-xs text-slate-500">{{ $done }}/{{ $total }}</span>
                    </div>
                    <ul class="divide-y divide-surface-border">
                        @foreach ($checklist as $row)
                            <li class="flex items-center gap-2 py-2">
                                <span class="w-4 h-4 rounded border {{ ($row['done'] ?? false) ? 'bg-emerald-500 border-emerald-500' : 'border-slate-300' }}"></span>
                                <span class="text-sm {{ ($row['done'] ?? false) ? 'line-through text-slate-500' : 'text-slate-800' }}">{{ $row['label'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @can('task.edit')
                <div class="card card-pad space-y-3">
                    <h2 class="text-base font-semibold">Quick status</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($statuses as $k => $label)
                            <form method="POST" action="{{ route('tasks.quickStatus', $task) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ $k }}">
                                <button type="submit" class="btn-secondary !h-9 {{ $task->status === $k ? '!bg-slate-900 !text-white' : '' }}">{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endcan
        </div>

        <aside class="space-y-4">
            <div class="card card-pad space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">Priority</span>
                    <span class="badge {{ $priorityChip[$task->priority] ?? '' }}">{{ $priorities[$task->priority] ?? $task->priority }}</span>
                </div>
                <div class="flex justify-between"><span class="text-slate-500">Assignee</span><span>{{ $task->assignedTo?->name ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Client</span><span>{{ $task->client?->name ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Brand</span>
                    <span class="badge bg-slate-50 text-slate-700">
                        <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $task->brand?->color ?? '#94a3b8' }}"></span>
                        {{ $task->brand?->name ?? '—' }}
                    </span>
                </div>
                <div class="flex justify-between"><span class="text-slate-500">Start</span><span>{{ $task->start_date?->format('Y-m-d') ?? '—' }}</span></div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Due</span>
                    <span class="{{ $overdue ? 'text-red-700 font-medium' : '' }}">{{ $task->due_date?->format('Y-m-d') ?? '—' }}</span>
                </div>
            </div>

            @include('partials.recent-activity', ['activitySubject' => $task])

            @canany(['task.edit','task.delete'])
                <div class="card card-pad space-y-2">
                    @can('task.edit')
                        <a href="{{ route('tasks.edit', $task) }}" class="btn-secondary w-full">Edit task</a>
                    @endcan
                    @can('task.delete')
                        <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Archive this task?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-secondary w-full text-red-700">Archive</button>
                        </form>
                    @endcan
                </div>
            @endcanany
        </aside>
    </div>
@endsection
