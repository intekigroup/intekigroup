@extends('layouts.app')

@section('title', $project->exists ? 'Edit project' : 'New project')

@section('content')
    @php
        $isEdit = $project->exists;
        $action = $isEdit ? route('projects.update', $project) : route('projects.store');
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit project' : 'New project' }}</h1>
            <p class="text-sm text-slate-500">{{ $isEdit ? $project->number : 'A number is generated from the selected brand on save.' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <div class="font-medium mb-1">Please fix the following:</div>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $action }}" class="space-y-5">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Identity</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Project name *</label>
                    <input type="text" name="name" value="{{ old('name', $project->name) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand *</label>
                    <select name="brand_id" class="select" required>
                        <option value="">— Select brand —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $project->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Client *</label>
                    <select name="client_id" class="select" required>
                        <option value="">— Select client —</option>
                        @foreach ($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $project->client_id) == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Project manager</label>
                    <select name="manager_id" class="select">
                        <option value="">— Unassigned —</option>
                        @foreach ($managers as $m)
                            <option value="{{ $m->id }}" @selected(old('manager_id', $project->manager_id) == $m->id)>{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Type *</label>
                    <select name="project_type" class="select" required>
                        @foreach ($types as $val => $label)
                            <option value="{{ $val }}" @selected(old('project_type', $project->project_type ?: 'software') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Schedule & budget</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Start date</label>
                    <input type="date" name="start_date" value="{{ old('start_date', optional($project->start_date)->format('Y-m-d') ?: $project->start_date) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Deadline</label>
                    <input type="date" name="deadline" value="{{ old('deadline', optional($project->deadline)->format('Y-m-d') ?: $project->deadline) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Budget (TZS)</label>
                    <input type="number" min="0" step="0.01" name="budget" value="{{ old('budget', $project->budget) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach ($statuses as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $project->status ?: 'draft') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Progress (%)</label>
                    <input type="range" min="0" max="100" name="progress" value="{{ old('progress', $project->progress ?? 0) }}" class="w-full" oninput="document.getElementById('progress-value').textContent = this.value + '%'">
                    <div class="text-xs text-slate-500 mt-1"><span id="progress-value">{{ old('progress', $project->progress ?? 0) }}%</span></div>
                </div>
            </div>
        </div>

        <div class="card card-pad">
            <label class="text-sm text-slate-600">Description</label>
            <textarea name="description" class="input textarea" rows="4">{{ old('description', $project->description) }}</textarea>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('projects.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create project' }}</button>
        </div>
    </form>
@endsection
