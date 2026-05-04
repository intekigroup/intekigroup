@extends('layouts.app')

@section('title', $package->exists ? 'Edit package' : 'New package')

@section('content')
    @php
        $isEdit = $package->exists;
        $action = $isEdit ? route('invitepro.packages.update', $package) : route('invitepro.packages.store');
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('invitepro.packages.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit package' : 'New package' }}</h1>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $action }}" class="space-y-5 max-w-3xl">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <div>
                <label class="text-sm text-slate-600">Name *</label>
                <input type="text" name="name" value="{{ old('name', $package->name) }}" class="input" required>
            </div>
            <div>
                <label class="text-sm text-slate-600">Description</label>
                <textarea name="description" class="input textarea" rows="2">{{ old('description', $package->description) }}</textarea>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="text-sm text-slate-600">Guest limit *</label>
                    <input type="number" min="0" name="guest_limit" value="{{ old('guest_limit', $package->guest_limit) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">WhatsApp incl. *</label>
                    <input type="number" min="0" name="whatsapp_included" value="{{ old('whatsapp_included', $package->whatsapp_included) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">SMS incl. *</label>
                    <input type="number" min="0" name="sms_included" value="{{ old('sms_included', $package->sms_included) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Price (TZS) *</label>
                    <input type="number" min="0" step="0.01" name="price" value="{{ old('price', $package->price) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Extra guest price *</label>
                    <input type="number" min="0" step="0.01" name="extra_guest_price" value="{{ old('extra_guest_price', $package->extra_guest_price) }}" class="input" required>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-2 border-t border-surface-border">
                @php
                    $flags = [
                        'card_design_included' => 'Card design included',
                        'qr_scanning'          => 'QR scanning',
                        'phone_followup'       => 'Phone follow-up',
                        'map_sharing'          => 'Map sharing',
                        'is_active'            => 'Active (selectable on events)',
                    ];
                @endphp
                @foreach ($flags as $name => $label)
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="{{ $name }}" value="0">
                        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $package->{$name} ?? false))>
                        <span class="text-sm text-slate-700">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('invitepro.packages.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create package' }}</button>
        </div>
    </form>
@endsection
