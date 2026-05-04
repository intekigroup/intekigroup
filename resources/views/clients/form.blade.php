@extends('layouts.app')

@section('title', $client->exists ? 'Edit client' : 'New client')

@section('content')
    @php
        $isEdit = $client->exists;
        $action = $isEdit ? route('clients.update', $client) : route('clients.store');
        $selected = old('brand_ids', $selectedBrand ?? []);
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit client' : 'New client' }}</h1>
            <p class="text-sm text-slate-500">{{ $isEdit ? $client->client_code : 'A code will be generated on save.' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <div class="font-medium mb-1">Please fix the following:</div>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $action }}" class="space-y-5">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Identity</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Client type *</label>
                    <select name="client_type" class="select">
                        @foreach (['individual','company','ngo','school','hospital','lodge','government','event'] as $t)
                            <option value="{{ $t }}" @selected(old('client_type', $client->client_type) === $t)>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Source</label>
                    <select name="source" class="select">
                        <option value="">—</option>
                        @foreach (['referral','instagram','whatsapp','website','walkin','call','facebook'] as $s)
                            <option value="{{ $s }}" @selected(old('source', $client->source) === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Display name *</label>
                    <input type="text" name="name" value="{{ old('name', $client->name) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Company / organisation</label>
                    <input type="text" name="company_name" value="{{ old('company_name', $client->company_name) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Contact</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Phone *</label>
                    <input type="text" name="phone" value="{{ old('phone', $client->phone) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">WhatsApp</label>
                    <input type="text" name="whatsapp" value="{{ old('whatsapp', $client->whatsapp) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Email</label>
                    <input type="email" name="email" value="{{ old('email', $client->email) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Region</label>
                    <input type="text" name="region" value="{{ old('region', $client->region) }}" class="input" placeholder="Dodoma, Dar, Arusha…">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Address</label>
                    <textarea name="address" class="input textarea" rows="2">{{ old('address', $client->address) }}</textarea>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Tax & assignment</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">TIN</label>
                    <input type="text" name="tin" value="{{ old('tin', $client->tin) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">VRN</label>
                    <input type="text" name="vrn" value="{{ old('vrn', $client->vrn) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Account manager</label>
                    <select name="assigned_user_id" class="select">
                        <option value="">— Unassigned —</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected(old('assigned_user_id', $client->assigned_user_id) == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <h2 class="text-base font-semibold">Brands *</h2>
            <p class="text-sm text-slate-500">Select every brand this client deals with. At least one is required.</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @foreach ($brands as $b)
                    <label class="flex items-center gap-2 px-3 py-2 rounded-lg border border-surface-border cursor-pointer hover:bg-slate-50">
                        <input type="checkbox" name="brand_ids[]" value="{{ $b->id }}" @checked(in_array($b->id, $selected))>
                        <span class="w-2.5 h-2.5 rounded-full" style="background-color:{{ $b->color }}"></span>
                        <span class="text-sm">{{ $b->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Marketing preferences</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @php
                    $prefs = [
                        'allow_whatsapp_marketing' => 'Allow WhatsApp marketing',
                        'allow_sms_marketing'      => 'Allow SMS marketing',
                        'allow_email_marketing'    => 'Allow email marketing',
                        'do_not_contact'           => 'Do not contact (overrides all)',
                    ];
                @endphp
                @foreach ($prefs as $key => $label)
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="{{ $key }}" value="0">
                        <input type="checkbox" name="{{ $key }}" value="1"
                               @checked(old($key, $client->{$key} ?? ($key !== 'do_not_contact')))>
                        <span class="text-sm text-slate-700">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="card card-pad">
            <label class="text-sm text-slate-600">Internal notes</label>
            <textarea name="notes" class="input textarea" rows="3">{{ old('notes', $client->notes) }}</textarea>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('clients.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create client' }}</button>
        </div>
    </form>
@endsection
