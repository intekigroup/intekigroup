@extends('layouts.app')

@section('title', $guest->exists ? 'Edit guest' : 'Add guest')

@section('content')
    @php
        $isEdit = $guest->exists;
        $action = $isEdit ? route('invitepro.guests.update', $guest) : route('invitepro.events.guests.store', $event);
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('invitepro.events.show', $event) }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit guest' : 'Add guest' }}</h1>
            <p class="text-sm text-slate-500">{{ $event->name }} · {{ $event->event_date?->format('M j, Y') }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $action }}" class="space-y-5 max-w-2xl">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Name *</label>
                    <input type="text" name="name" value="{{ old('name', $guest->name) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Phone *</label>
                    <input type="text" name="phone" value="{{ old('phone', $guest->phone) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">WhatsApp</label>
                    <input type="text" name="whatsapp" value="{{ old('whatsapp', $guest->whatsapp) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Card type *</label>
                    <select name="card_type" class="select" required>
                        @foreach (['single','double','family','custom'] as $t)
                            <option value="{{ $t }}" @selected(old('card_type', $guest->card_type ?: 'single') === $t)>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Allowed guests *</label>
                    <input type="number" min="1" max="50" name="allowed_guests" value="{{ old('allowed_guests', $guest->allowed_guests ?? 1) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Side</label>
                    <select name="side" class="select">
                        @foreach ([null => '—', 'groom' => 'Groom', 'bride' => 'Bride', 'both' => 'Both', 'general' => 'General'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('side', $guest->side) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Table number</label>
                    <input type="text" name="table_number" value="{{ old('table_number', $guest->table_number) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach (['not_sent','sent','delivered','failed','confirmed','declined','representative','scanned','duplicate_scan'] as $s)
                            <option value="{{ $s }}" @selected(old('status', $guest->status ?: 'not_sent') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_vip" value="0">
                        <input type="checkbox" name="is_vip" value="1" @checked(old('is_vip', $guest->is_vip))>
                        <span class="text-sm text-slate-700">VIP</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('invitepro.events.show', $event) }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Add guest' }}</button>
        </div>
    </form>
@endsection
