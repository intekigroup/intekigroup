@extends('layouts.app')

@section('title', $event->exists ? 'Edit event' : 'New event')

@section('content')
    @php
        $isEdit = $event->exists;
        $action = $isEdit ? route('invitepro.events.update', $event) : route('invitepro.events.store');
        $selectedChannels = old('channels', $event->channels ?? ['whatsapp']);
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit event' : 'New event' }}</h1>
            <p class="text-sm text-slate-500">{{ $isEdit ? $event->number : 'A number is generated from the selected brand on save.' }}</p>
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
            <h2 class="text-base font-semibold">Event</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Event name *</label>
                    <input type="text" name="name" value="{{ old('name', $event->name) }}" class="input" placeholder="e.g. Christopher & Elizabeth wedding" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand *</label>
                    <select name="brand_id" class="select" required>
                        <option value="">— Select brand —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $event->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Client *</label>
                    <select name="client_id" class="select" required>
                        <option value="">— Select client —</option>
                        @foreach ($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $event->client_id) == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Type *</label>
                    <select name="event_type" class="select" required>
                        @foreach ($types as $val => $label)
                            <option value="{{ $val }}" @selected(old('event_type', $event->event_type ?: 'wedding') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Date & time *</label>
                    <input type="datetime-local" name="event_date" value="{{ old('event_date', optional($event->event_date)->format('Y-m-d\TH:i') ?: $event->event_date) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Package</label>
                    <select name="package_id" class="select">
                        <option value="">— None —</option>
                        @foreach ($packages as $p)
                            <option value="{{ $p->id }}" @selected(old('package_id', $event->package_id) == $p->id)>{{ $p->name }} · TZS {{ number_format($p->price) }} · {{ $p->guest_limit }} guests</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Operator</label>
                    <select name="operator_id" class="select">
                        <option value="">— Unassigned —</option>
                        @foreach ($operators as $u)
                            <option value="{{ $u->id }}" @selected(old('operator_id', $event->operator_id) == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach ($statuses as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $event->status ?: 'draft') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Estimated guests</label>
                    <input type="number" min="0" name="estimated_guests" value="{{ old('estimated_guests', $event->estimated_guests ?? 0) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Venue</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Venue name *</label>
                    <input type="text" name="venue_name" value="{{ old('venue_name', $event->venue_name) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Region</label>
                    <input type="text" name="region" value="{{ old('region', $event->region) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Address</label>
                    <textarea name="venue_address" class="input textarea" rows="2">{{ old('venue_address', $event->venue_address) }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Map URL</label>
                    <input type="url" name="map_url" value="{{ old('map_url', $event->map_url) }}" class="input" placeholder="https://maps.google.com/...">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Latitude</label>
                    <input type="number" step="any" name="latitude" value="{{ old('latitude', $event->latitude) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Longitude</label>
                    <input type="number" step="any" name="longitude" value="{{ old('longitude', $event->longitude) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <h2 class="text-base font-semibold">Distribution channels</h2>
            <div class="grid grid-cols-3 gap-2">
                @foreach (['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'] as $ch => $label)
                    <label class="flex items-center gap-2 px-3 py-2 rounded-lg border border-surface-border cursor-pointer hover:bg-slate-50">
                        <input type="checkbox" name="channels[]" value="{{ $ch }}" @checked(in_array($ch, $selectedChannels))>
                        <span class="text-sm">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('invitepro.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create event' }}</button>
        </div>
    </form>
@endsection
