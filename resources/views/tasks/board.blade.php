@extends('layouts.app')

@section('title', 'Task board')

@php
    $priorityChip = [
        'low'    => 'bg-slate-100 text-slate-600',
        'normal' => 'bg-sky-50 text-sky-700',
        'high'   => 'bg-amber-50 text-amber-700',
        'urgent' => 'bg-red-50 text-red-700',
    ];
    $colHeader = [
        'todo'             => 'border-slate-300',
        'in_progress'      => 'border-sky-400',
        'waiting_client'   => 'border-amber-400',
        'waiting_approval' => 'border-violet-400',
        'completed'        => 'border-emerald-400',
        'cancelled'        => 'border-slate-300',
    ];
@endphp

@section('content')
    @include('tasks._header')
    @include('tasks._filters')

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3" id="kanban-board">
        @foreach ($columns as $key => $items)
            <div class="card card-pad space-y-2 border-t-4 {{ $colHeader[$key] ?? 'border-slate-300' }}">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">{{ $statuses[$key] }}</h3>
                    <span class="text-xs text-slate-500" data-col-count>{{ $items->count() }}</span>
                </div>
                <div class="space-y-2 min-h-[40px] kanban-col" data-status="{{ $key }}">
                    @forelse ($items as $t)
                        @php $overdue = $t->due_date && $t->due_date->lt(now()->startOfDay()) && ! in_array($t->status, ['completed','cancelled']); @endphp
                        <div class="kanban-card block rounded-lg border border-surface-border p-2.5 bg-white hover:bg-slate-50 cursor-grab active:cursor-grabbing"
                             data-task-id="{{ $t->id }}"
                             data-task-href="{{ route('tasks.show', $t) }}">
                            <div class="text-sm font-medium text-slate-800 leading-snug">{{ $t->title }}</div>
                            <div class="text-xs text-slate-500 mt-1">
                                @if ($t->brand)
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $t->brand->color }}"></span>
                                        {{ $t->brand->name }}
                                    </span>
                                @endif
                                @if ($t->due_date)
                                    <span class="ml-1 {{ $overdue ? 'text-red-700 font-medium' : '' }}">· due {{ $t->due_date->format('M d') }}</span>
                                @endif
                            </div>
                            <div class="flex items-center justify-between mt-2">
                                <span class="badge {{ $priorityChip[$t->priority] ?? '' }} !text-xs">{{ $priorities[$t->priority] ?? $t->priority }}</span>
                                <span class="text-xs text-slate-500">{{ $t->assignedTo?->name ?? 'Unassigned' }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-xs text-slate-400 italic kanban-empty">No tasks</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    @can('task.edit')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js" integrity="sha384-Zf05M0DT+L+nB1mpLp4Ucu7M1xmAEKj3VtDhHkA8sErh7BGhzSeMmsnGuq3KbNqd" crossorigin="anonymous" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof Sortable === 'undefined') return;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

            // Click-to-open (suppressed during drag)
            let dragging = false;
            document.querySelectorAll('.kanban-card').forEach(card => {
                card.addEventListener('click', e => {
                    if (!dragging) window.location.href = card.dataset.taskHref;
                });
            });

            const refreshCounts = () => {
                document.querySelectorAll('.kanban-col').forEach(col => {
                    const n = col.querySelectorAll('.kanban-card').length;
                    col.parentElement.querySelector('[data-col-count]').textContent = n;
                    const empty = col.querySelector('.kanban-empty');
                    if (n === 0 && !empty) {
                        const e = document.createElement('div');
                        e.className = 'text-xs text-slate-400 italic kanban-empty';
                        e.textContent = 'No tasks';
                        col.appendChild(e);
                    } else if (n > 0 && empty) {
                        empty.remove();
                    }
                });
            };

            document.querySelectorAll('.kanban-col').forEach(col => {
                new Sortable(col, {
                    group: 'kanban',
                    animation: 150,
                    draggable: '.kanban-card',
                    ghostClass: 'opacity-40',
                    onStart: () => { dragging = true; },
                    onEnd: async (evt) => {
                        setTimeout(() => { dragging = false; }, 50);
                        const card = evt.item;
                        const newStatus = evt.to.dataset.status;
                        const oldStatus = evt.from.dataset.status;
                        if (newStatus === oldStatus) return;

                        const taskId = card.dataset.taskId;
                        try {
                            const r = await fetch(`{{ url('/tasks') }}/${taskId}/status`, {
                                method: 'POST',
                                headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json'},
                                body: 'status=' + encodeURIComponent(newStatus),
                            });
                            if (!r.ok) throw new Error('HTTP ' + r.status);
                            refreshCounts();
                        } catch (err) {
                            evt.from.appendChild(card);
                            refreshCounts();
                            alert('Could not update task status. Reverted.');
                        }
                    },
                });
            });
        });
    </script>
    @endcan
@endsection
