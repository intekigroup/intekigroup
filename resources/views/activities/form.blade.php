@extends('layouts.app')

@section('title', $activity->exists ? 'Edit activity' : 'Log activity')

@section('content')
    @php
        $isEdit = $activity->exists;
        $action = $isEdit ? route('activities.update', $activity) : route('activities.store');
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit activity' : 'Log activity' }}</h1>
            <p class="text-sm text-slate-500">{{ $isEdit ? $activity->number : 'Number is generated on save.' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $action }}" class="space-y-5">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Context</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Staff</label>
                    <select name="staff_id" class="select">
                        <option value="">— Self / unassigned —</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" @selected(old('staff_id', $activity->staff_id) == $s->id)>{{ $s->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand *</label>
                    <select name="brand_id" class="select" required>
                        <option value="">— Select brand —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $activity->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Date *</label>
                    <input type="date" name="activity_date" value="{{ old('activity_date', optional($activity->activity_date)->format('Y-m-d') ?: $activity->activity_date) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Type *</label>
                    <select name="activity_type" class="select" required>
                        @foreach ($types as $val => $label)
                            <option value="{{ $val }}" @selected(old('activity_type', $activity->activity_type ?: 'design') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Work location *</label>
                    <select name="work_location" class="select" required>
                        @foreach (['office','remote','hybrid','field'] as $loc)
                            <option value="{{ $loc }}" @selected(old('work_location', $activity->work_location ?: 'office') === $loc)>{{ ucfirst($loc) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Hours logged</label>
                    <input type="number" min="0" max="24" step="0.25" name="hours_logged" value="{{ old('hours_logged', $activity->hours_logged ?? 0) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Start time</label>
                    <input type="time" name="start_time" value="{{ old('start_time', $activity->start_time) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">End time</label>
                    <input type="time" name="end_time" value="{{ old('end_time', $activity->end_time) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Work log</h2>
            <div>
                <label class="text-sm text-slate-600">Summary *</label>
                <textarea name="summary" class="input textarea" rows="3" placeholder="What did you work on?" required>{{ old('summary', $activity->summary) }}</textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Output / deliverable</label>
                    <textarea name="output" class="input textarea" rows="3">{{ old('output', $activity->output) }}</textarea>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Challenges</label>
                    <textarea name="challenges" class="input textarea" rows="3">{{ old('challenges', $activity->challenges) }}</textarea>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Next action</label>
                    <textarea name="next_action" class="input textarea" rows="3">{{ old('next_action', $activity->next_action) }}</textarea>
                </div>
            </div>
            <label class="flex items-center gap-2">
                <input type="hidden" name="support_needed" value="0">
                <input type="checkbox" name="support_needed" value="1" @checked(old('support_needed', $activity->support_needed))>
                <span class="text-sm text-slate-700">Support needed (flag for management review)</span>
            </label>
        </div>

        <div class="card card-pad">
            <label class="text-sm text-slate-600">Save as *</label>
            <select name="status" class="select max-w-xs">
                <option value="draft" @selected(old('status', $activity->status ?: 'draft') === 'draft')>Draft (private)</option>
                <option value="submitted" @selected(old('status') === 'submitted')>Submitted (locks edit until reviewed)</option>
            </select>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('activities.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Log activity' }}</button>
        </div>
    </form>
@endsection
