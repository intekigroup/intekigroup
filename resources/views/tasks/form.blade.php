@extends('layouts.app')

@section('title', $task->exists ? 'Edit task' : 'New task')

@php
    $checklist = old('checklist', is_array($task->checklist) ? $task->checklist : []);
    if (empty($checklist)) $checklist = [['label' => '', 'done' => false]];
@endphp

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('tasks.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $task->exists ? 'Edit task' : 'New task' }}</h1>
            <p class="text-sm text-slate-500">{{ $task->exists ? $task->title : 'Track work for a brand, client or project' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $task->exists ? route('tasks.update', $task) : route('tasks.store') }}"
          class="space-y-5">
        @csrf
        @if ($task->exists) @method('PUT') @endif
        <input type="hidden" name="related_type" value="{{ old('related_type', $task->related_type) }}">
        <input type="hidden" name="related_id"   value="{{ old('related_id', $task->related_id) }}">

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Details</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Title *</label>
                    <input type="text" name="title" value="{{ old('title', $task->title) }}" class="input" required autofocus>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Description</label>
                    <textarea name="description" class="input textarea" rows="4">{{ old('description', $task->description) }}</textarea>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Priority *</label>
                    <select name="priority" class="select" required>
                        @foreach ($priorities as $k => $v)
                            <option value="{{ $k }}" @selected(old('priority', $task->priority ?? 'normal') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach ($statuses as $k => $v)
                            <option value="{{ $k }}" @selected(old('status', $task->status ?? 'todo') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Start date</label>
                    <input type="date" name="start_date" value="{{ old('start_date', optional($task->start_date)->toDateString()) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Due date</label>
                    <input type="date" name="due_date" value="{{ old('due_date', optional($task->due_date)->toDateString()) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Routing</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Brand</label>
                    <select name="brand_id" class="select">
                        <option value="">— None —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $task->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Client</label>
                    <select name="client_id" class="select">
                        <option value="">— None —</option>
                        @foreach ($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $task->client_id) == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Assignee</label>
                    <select name="assigned_to_id" class="select">
                        <option value="">— Unassigned —</option>
                        @foreach ($assignees as $u)
                            <option value="{{ $u->id }}" @selected(old('assigned_to_id', $task->assigned_to_id) == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold">Checklist</h2>
                <button type="button" class="btn-secondary !h-8" data-action="add-checklist">+ Add item</button>
            </div>
            <div id="checklist-rows" class="space-y-2">
                @foreach ($checklist as $i => $row)
                    <div class="flex items-center gap-2 checklist-row">
                        <input type="hidden" name="checklist[{{ $i }}][done]" value="0">
                        <input type="checkbox" name="checklist[{{ $i }}][done]" value="1" @checked(($row['done'] ?? false))>
                        <input type="text" name="checklist[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" class="input flex-1" placeholder="Sub-task description">
                        <button type="button" class="ico-btn text-red-600 hover:bg-red-50" data-action="remove-checklist">×</button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('tasks.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $task->exists ? 'Save changes' : 'Create task' }}</button>
        </div>
    </form>

    <script>
        (function () {
            const rows = document.getElementById('checklist-rows');
            function reindex() {
                rows.querySelectorAll('.checklist-row').forEach((r, i) => {
                    r.querySelectorAll('input').forEach((inp) => {
                        inp.name = inp.name.replace(/checklist\[\d+\]/, `checklist[${i}]`);
                    });
                });
            }
            function template(i) {
                return `<div class="flex items-center gap-2 checklist-row">
                    <input type="hidden" name="checklist[${i}][done]" value="0">
                    <input type="checkbox" name="checklist[${i}][done]" value="1">
                    <input type="text" name="checklist[${i}][label]" class="input flex-1" placeholder="Sub-task description">
                    <button type="button" class="ico-btn text-red-600 hover:bg-red-50" data-action="remove-checklist">×</button>
                </div>`;
            }
            document.addEventListener('click', (e) => {
                if (e.target.closest('[data-action="add-checklist"]')) {
                    const i = rows.querySelectorAll('.checklist-row').length;
                    rows.insertAdjacentHTML('beforeend', template(i));
                }
                if (e.target.closest('[data-action="remove-checklist"]')) {
                    e.target.closest('.checklist-row').remove();
                    reindex();
                }
            });
        })();
    </script>
@endsection
