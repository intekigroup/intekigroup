@extends('layouts.app')

@section('title', $rule->exists ? 'Edit rule' : 'New automation rule')

@php
    $tc = old('trigger_config', $rule->trigger_config ?? []);
    $ac = old('action_config',  $rule->action_config  ?? []);
@endphp

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('automation.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $rule->exists ? 'Edit rule' : 'New automation rule' }}</h1>
            <p class="text-sm text-slate-500">When the trigger condition is met, run the action automatically</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $rule->exists ? route('automation.update', $rule) : route('automation.store') }}"
          class="space-y-5">
        @csrf
        @if ($rule->exists) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Rule</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Name *</label>
                    <input type="text" name="name" value="{{ old('name', $rule->name) }}" class="input" required autofocus placeholder="Overdue invoice WhatsApp reminder">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Description</label>
                    <textarea name="description" class="input textarea" rows="2">{{ old('description', $rule->description) }}</textarea>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand scope</label>
                    <select name="brand_id" class="select">
                        <option value="">All brands</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $rule->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $rule->is_active ?? true))>
                        <span class="text-sm text-slate-700">Active</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Trigger</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">When *</label>
                    <select name="trigger" class="select" required id="trigger-select">
                        @foreach ($triggers as $k => $v)
                            <option value="{{ $k }}" @selected(old('trigger', $rule->trigger) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div data-show-for="lead.untouched">
                    <label class="text-sm text-slate-600">Untouched for (days)</label>
                    <input type="number" min="1" max="365" name="trigger_config[days]" value="{{ $tc['days'] ?? 7 }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Action</h2>
            <div>
                <label class="text-sm text-slate-600">Then *</label>
                <select name="action" class="select" required id="action-select">
                    @foreach ($actions as $k => $v)
                        <option value="{{ $k }}" @selected(old('action', $rule->action) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>

            <div data-show-for="log_communication" class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="text-sm text-slate-600">Channel</label>
                        <select name="action_config[channel]" class="select">
                            @foreach (['whatsapp'=>'WhatsApp','sms'=>'SMS','email'=>'Email','call'=>'Phone call','internal'=>'Internal note'] as $k=>$v)
                                <option value="{{ $k }}" @selected(($ac['channel'] ?? 'whatsapp') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Message type</label>
                        <select name="action_config[message_type]" class="select">
                            @foreach (['marketing','sales','operational','reminder','support','internal','announcement'] as $t)
                                <option value="{{ $t }}" @selected(($ac['message_type'] ?? 'reminder') === $t)>{{ ucfirst($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-slate-600">Subject (email)</label>
                        <input type="text" name="action_config[subject]" value="{{ $ac['subject'] ?? '' }}" class="input">
                    </div>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Body</label>
                    <textarea name="action_config[body]" class="input textarea" rows="4">{{ $ac['body'] ?? '' }}</textarea>
                    <p class="text-xs text-slate-500 mt-1">Variables: <code>{client_name}</code>, <code>{brand_name}</code>, <code>{number}</code>, <code>{due_date}</code>, <code>{amount}</code></p>
                </div>
            </div>

            <div data-show-for="create_task" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Task title</label>
                    <input type="text" name="action_config[title]" value="{{ $ac['title'] ?? '' }}" class="input" placeholder="Follow up on {subject_label}">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Task description</label>
                    <textarea name="action_config[description]" class="input textarea" rows="3">{{ $ac['description'] ?? '' }}</textarea>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Priority</label>
                    <select name="action_config[priority]" class="select">
                        @foreach (['low','normal','high','urgent'] as $p)
                            <option value="{{ $p }}" @selected(($ac['priority'] ?? 'high') === $p)>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Due in (days)</label>
                    <input type="number" min="0" max="60" name="action_config[due_in_days]" value="{{ $ac['due_in_days'] ?? 1 }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Assign to</label>
                    <select name="action_config[assigned_to_id]" class="select">
                        <option value="">— Unassigned —</option>
                        @foreach ($assignees as $u)
                            <option value="{{ $u->id }}" @selected(($ac['assigned_to_id'] ?? null) == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div data-show-for="mark_status">
                <label class="text-sm text-slate-600">Set status to</label>
                <input type="text" name="action_config[status]" value="{{ $ac['status'] ?? 'overdue' }}" class="input" placeholder="overdue, waiting_client, …">
                <p class="text-xs text-slate-500 mt-1">Use a value valid for the trigger's record type (invoices: <code>overdue</code>; tasks: <code>waiting_client</code>; etc.)</p>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('automation.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $rule->exists ? 'Save changes' : 'Create rule' }}</button>
        </div>
    </form>

    <script>
        (function () {
            const trigger = document.getElementById('trigger-select');
            const action  = document.getElementById('action-select');
            function syncVisibility() {
                document.querySelectorAll('[data-show-for]').forEach((el) => {
                    const want = el.getAttribute('data-show-for');
                    const visible = (want === trigger.value) || (want === action.value);
                    el.style.display = visible ? '' : 'none';
                });
            }
            trigger.addEventListener('change', syncVisibility);
            action.addEventListener('change', syncVisibility);
            syncVisibility();
        })();
    </script>
@endsection
