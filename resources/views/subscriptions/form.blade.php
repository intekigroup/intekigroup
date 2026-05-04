@extends('layouts.app')

@section('title', $sub->exists ? 'Edit subscription' : 'New subscription')

@section('content')
    @php
        $isEdit = $sub->exists;
        $action = $isEdit ? route('subscriptions.update', $sub) : route('subscriptions.store');
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit subscription' : 'New subscription' }}</h1>
            <p class="text-sm text-slate-500">{{ $isEdit ? $sub->number : 'A number is generated from the selected brand on save.' }}</p>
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
            <h2 class="text-base font-semibold">Account</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Brand *</label>
                    <select name="brand_id" class="select" required>
                        <option value="">— Select brand —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $sub->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Client *</label>
                    <select name="client_id" class="select" required>
                        <option value="">— Select client —</option>
                        @foreach ($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $sub->client_id) == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Product *</label>
                    <select name="product" class="select" required>
                        @foreach ($products as $val => $label)
                            <option value="{{ $val }}" @selected(old('product', $sub->product ?: 'softshop') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Service catalog</label>
                    <select name="service_id" class="select">
                        <option value="">—</option>
                        @foreach ($services as $svc)
                            <option value="{{ $svc->id }}" @selected(old('service_id', $sub->service_id) == $svc->id)>{{ $svc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Package name *</label>
                    <input type="text" name="package" value="{{ old('package', $sub->package) }}" class="input" placeholder="e.g. SoftShop Standard" required>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Billing</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Billing cycle *</label>
                    <select name="billing_cycle" class="select" required>
                        @foreach ($cycles as $val => $label)
                            <option value="{{ $val }}" @selected(old('billing_cycle', $sub->billing_cycle ?: 'monthly') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Start date *</label>
                    <input type="date" name="start_date" value="{{ old('start_date', optional($sub->start_date)->format('Y-m-d') ?: $sub->start_date) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Expiry date *</label>
                    <input type="date" name="expiry_date" value="{{ old('expiry_date', optional($sub->expiry_date)->format('Y-m-d') ?: $sub->expiry_date) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Setup fee</label>
                    <input type="number" min="0" step="0.01" name="setup_fee" value="{{ old('setup_fee', $sub->setup_fee ?? 0) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Subscription fee *</label>
                    <input type="number" min="0" step="0.01" name="subscription_fee" value="{{ old('subscription_fee', $sub->subscription_fee ?? 0) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach ($statuses as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $sub->status ?: 'draft') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Limits & support</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Users allowed *</label>
                    <input type="number" min="1" name="users_allowed" value="{{ old('users_allowed', $sub->users_allowed ?? 1) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Branches allowed *</label>
                    <input type="number" min="1" name="branches_allowed" value="{{ old('branches_allowed', $sub->branches_allowed ?? 1) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Support level *</label>
                    <select name="support_level" class="select" required>
                        @foreach ($supportLevels as $val => $label)
                            <option value="{{ $val }}" @selected(old('support_level', $sub->support_level ?: 'basic') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('subscriptions.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create subscription' }}</button>
        </div>
    </form>
@endsection
