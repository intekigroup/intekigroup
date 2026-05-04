@extends('layouts.app')

@section('title', 'Tasks')

@php
    $priorityChip = [
        'low'    => 'bg-slate-100 text-slate-600',
        'normal' => 'bg-sky-50 text-sky-700',
        'high'   => 'bg-amber-50 text-amber-700',
        'urgent' => 'bg-red-50 text-red-700',
    ];
    $statusChip = [
        'todo'             => 'bg-slate-100 text-slate-700',
        'in_progress'      => 'bg-sky-50 text-sky-700',
        'waiting_client'   => 'bg-amber-50 text-amber-700',
        'waiting_approval' => 'bg-violet-50 text-violet-700',
        'completed'        => 'bg-emerald-50 text-emerald-700',
        'cancelled'        => 'bg-slate-100 text-slate-500 line-through',
    ];
@endphp

@section('content')
    @include('tasks._header')
    @include('tasks._filters')

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Task</th>
                    <th>Brand</th>
                    <th>Client</th>
                    <th>Assignee</th>
                    <th>Due</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tasks as $t)
                    @php $overdue = $t->due_date && $t->due_date->lt(now()->startOfDay()) && ! in_array($t->status, ['completed','cancelled']); @endphp
                    <tr>
                        <td>
                            <div class="font-medium text-slate-800">
                                <a href="{{ route('tasks.show', $t) }}" class="hover:underline">{{ $t->title }}</a>
                            </div>
                            @if (is_array($t->checklist) && count($t->checklist))
                                @php $done = collect($t->checklist)->where('done', true)->count(); $total = count($t->checklist); @endphp
                                <div class="text-xs text-slate-500">Checklist: {{ $done }}/{{ $total }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($t->brand)
                                <span class="badge bg-slate-50 text-slate-700">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $t->brand->color }}"></span>
                                    {{ $t->brand->name }}
                                </span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="text-slate-700">{{ $t->client?->name ?? '—' }}</td>
                        <td class="text-slate-700">{{ $t->assignedTo?->name ?? '—' }}</td>
                        <td>
                            <span class="{{ $overdue ? 'text-red-700 font-medium' : 'text-slate-700' }}">
                                {{ $t->due_date?->format('Y-m-d') ?? '—' }}
                            </span>
                        </td>
                        <td><span class="badge {{ $priorityChip[$t->priority] ?? 'bg-slate-100 text-slate-700' }}">{{ $priorities[$t->priority] ?? $t->priority }}</span></td>
                        <td><span class="badge {{ $statusChip[$t->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $statuses[$t->status] ?? $t->status }}</span></td>
                        <td class="text-right">
                            <a href="{{ route('tasks.show', $t) }}" class="text-sm text-inteki-700 hover:underline">View</a>
                            @can('task.edit')
                                <span class="text-slate-300 mx-1">·</span>
                                <a href="{{ route('tasks.edit', $t) }}" class="text-sm text-inteki-700 hover:underline">Edit</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No tasks found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($tasks as $t)
            @php $overdue = $t->due_date && $t->due_date->lt(now()->startOfDay()) && ! in_array($t->status, ['completed','cancelled']); @endphp
            <a href="{{ route('tasks.show', $t) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $t->title }}</div>
                    <span class="badge {{ $priorityChip[$t->priority] ?? '' }}">{{ $priorities[$t->priority] ?? $t->priority }}</span>
                </div>
                <div class="text-xs text-slate-500">
                    {{ $t->assignedTo?->name ?? 'Unassigned' }} ·
                    <span class="{{ $overdue ? 'text-red-700' : '' }}">due {{ $t->due_date?->format('Y-m-d') ?? '—' }}</span>
                </div>
                <div class="mt-2"><span class="badge {{ $statusChip[$t->status] ?? '' }}">{{ $statuses[$t->status] ?? $t->status }}</span></div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No tasks found.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $tasks->links() }}</div>
@endsection
