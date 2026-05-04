@extends('layouts.app')

@section('title', $lead->exists ? 'Edit lead' : 'New lead')

@section('content')
    @php
        $isEdit = $lead->exists;
        $action = $isEdit ? route('leads.update', $lead) : route('leads.store');
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit lead' : 'New lead' }}</h1>
            <p class="text-sm text-slate-500">{{ $isEdit ? $lead->lead_code : 'A lead code will be generated on save.' }}</p>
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
            <h2 class="text-base font-semibold">Lead</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Brand *</label>
                    <select name="brand_id" class="select" required>
                        <option value="">— Select brand —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $lead->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Existing client</label>
                    <select name="client_id" class="select">
                        <option value="">— New / unknown —</option>
                        @foreach ($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $lead->client_id) == $c->id)>{{ $c->name }} ({{ $c->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Name *</label>
                    <input type="text" name="name" value="{{ old('name', $lead->name) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Phone *</label>
                    <input type="text" name="phone" value="{{ old('phone', $lead->phone) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">WhatsApp</label>
                    <input type="text" name="whatsapp" value="{{ old('whatsapp', $lead->whatsapp) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Email</label>
                    <input type="email" name="email" value="{{ old('email', $lead->email) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Pipeline</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Service of interest</label>
                    <select name="service_id" class="select">
                        <option value="">—</option>
                        @foreach ($services as $s)
                            <option value="{{ $s->id }}" @selected(old('service_id', $lead->service_id) == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Source</label>
                    <select name="source" class="select">
                        <option value="">—</option>
                        @foreach (['referral','instagram','whatsapp','sms','website','walkin','call','facebook'] as $s)
                            <option value="{{ $s }}" @selected(old('source', $lead->source) === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Estimated budget (TZS)</label>
                    <input type="number" min="0" step="0.01" name="estimated_budget" value="{{ old('estimated_budget', $lead->estimated_budget) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Assigned to</label>
                    <select name="assigned_user_id" class="select">
                        <option value="">— Unassigned —</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected(old('assigned_user_id', $lead->assigned_user_id) == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Priority *</label>
                    <select name="priority" class="select" required>
                        @foreach (['low','normal','high','urgent'] as $p)
                            <option value="{{ $p }}" @selected(old('priority', $lead->priority) === $p)>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach ($statuses as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $lead->status) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Next follow-up</label>
                    <input type="datetime-local" name="next_followup_at"
                           value="{{ old('next_followup_at', $lead->next_followup_at?->format('Y-m-d\TH:i')) }}"
                           class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <div>
                <label class="text-sm text-slate-600">Notes</label>
                <textarea name="notes" class="input textarea" rows="3">{{ old('notes', $lead->notes) }}</textarea>
            </div>
            <div>
                <label class="text-sm text-slate-600">Lost reason (only if lost)</label>
                <textarea name="lost_reason" class="input textarea" rows="2">{{ old('lost_reason', $lead->lost_reason) }}</textarea>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('leads.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create lead' }}</button>
        </div>
    </form>
@endsection
