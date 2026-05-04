@extends('layouts.app')

@section('title', $project->exists ? 'Edit video project' : 'New video project')

@section('content')
    @php
        $isEdit = $project->exists;
        $action = $isEdit ? route('timeless.update', $project) : route('timeless.store');
        $crewText = old('crew_assigned_text', is_array($project->crew_assigned ?? null) ? implode("\n", $project->crew_assigned) : '');
        $equipText = old('equipment_needed_text', is_array($project->equipment_needed ?? null) ? implode("\n", $project->equipment_needed) : '');
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit video project' : 'New video project' }}</h1>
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
            <h2 class="text-base font-semibold">Project</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Title *</label>
                    <input type="text" name="title" value="{{ old('title', $project->title) }}" class="input" required>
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
                    <label class="text-sm text-slate-600">Type *</label>
                    <select name="project_type" class="select" required>
                        @foreach ($types as $val => $label)
                            <option value="{{ $val }}" @selected(old('project_type', $project->project_type ?: 'event') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach ($statuses as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $project->status ?: 'new_inquiry') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Package</label>
                    <input type="text" name="package" value="{{ old('package', $project->package) }}" class="input" placeholder="e.g. Wedding full coverage">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Delivery format</label>
                    <select name="delivery_format" class="select">
                        <option value="">—</option>
                        @foreach ($formats as $val => $label)
                            <option value="{{ $val }}" @selected(old('delivery_format', $project->delivery_format) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Schedule</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Shoot date & time</label>
                    <input type="datetime-local" name="shoot_date" value="{{ old('shoot_date', optional($project->shoot_date)->format('Y-m-d\TH:i') ?: $project->shoot_date) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Editing deadline</label>
                    <input type="date" name="editing_deadline" value="{{ old('editing_deadline', optional($project->editing_deadline)->format('Y-m-d') ?: $project->editing_deadline) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Location</label>
                    <input type="text" name="location" value="{{ old('location', $project->location) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Crew & equipment</h2>
            <p class="text-xs text-slate-500">One per line, or comma-separated.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Crew assigned</label>
                    <textarea name="crew_assigned_text" class="input textarea" rows="4" placeholder="Issa Hamis (lead camera)&#10;Maria Nduhiwe (drone)">{{ $crewText }}</textarea>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Equipment needed</label>
                    <textarea name="equipment_needed_text" class="input textarea" rows="4" placeholder="Sony A7IV&#10;DJI Mavic 3&#10;2× wireless lav mics">{{ $equipText }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('timeless.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create project' }}</button>
        </div>
    </form>
@endsection
