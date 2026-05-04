@extends('layouts.app')

@section('title', $user->exists ? 'Edit user · ' . $user->name : 'New user')

@php
    $isSelf = $user->exists && auth()->id() === $user->id;
@endphp

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.users.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $user->exists ? $user->name : 'New user' }}</h1>
            <p class="text-sm text-slate-500">
                {{ $user->exists ? $user->email : 'Add a new login + role assignment' }}
                @if ($isSelf) · <span class="text-amber-700">that's you — login & status fields are locked for safety</span> @endif
            </p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $user->exists ? route('settings.users.update', $user) : route('settings.users.store') }}"
          class="space-y-5">
        @csrf
        @if ($user->exists) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Identity</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Full name *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="input" required autofocus>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Email *</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="input" placeholder="+255 …">
                </div>
                <div>
                    <label class="text-sm text-slate-600">{{ $user->exists ? 'New password (blank to keep)' : 'Password *' }}</label>
                    <input type="password" name="password" class="input" minlength="8" {{ $user->exists ? '' : 'required' }} autocomplete="new-password">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Access</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required @disabled($isSelf)>
                        @foreach (['active','suspended','invited'] as $s)
                            <option value="{{ $s }}" @selected(old('status', $user->status ?? 'active') === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="can_login" value="0">
                        <input type="checkbox" name="can_login" value="1" @checked(old('can_login', $user->can_login ?? true)) @disabled($isSelf)>
                        <span class="text-sm text-slate-700">Can sign in</span>
                    </label>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Default brand</label>
                    <select name="default_brand_id" class="select">
                        <option value="">— None —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('default_brand_id', $user->default_brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <h2 class="text-base font-semibold">Brands they work in</h2>
            <p class="text-xs text-slate-500">Used by reports and brand-scoped data filters.</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2">
                @foreach ($brands as $b)
                    <label class="flex items-center gap-2 rounded-md border border-surface-border px-3 py-2">
                        <input type="checkbox" name="brand_ids[]" value="{{ $b->id }}" @checked(in_array($b->id, old('brand_ids', $assignedBrands)))>
                        <span class="w-2 h-2 rounded-full" style="background-color:{{ $b->color }}"></span>
                        <span class="text-sm text-slate-800">{{ $b->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold">Roles</h2>
                <span class="text-xs text-slate-500">Permissions are inherited from each role.</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                @foreach ($roles as $r)
                    @php
                        $checked = in_array($r->id, old('role_ids', $assignedRoles));
                        $isSuper = strcasecmp($r->name, 'Super Admin') === 0;
                        $lockSuper = $isSelf && $isSuper && $checked; // self can't drop Super Admin
                    @endphp
                    <label class="flex items-center gap-2 rounded-md border border-surface-border px-3 py-2 {{ $lockSuper ? 'bg-amber-50' : '' }}">
                        <input type="checkbox" name="role_ids[]" value="{{ $r->id }}" @checked($checked) @disabled($lockSuper)>
                        @if ($lockSuper)
                            {{-- keep value submitted even when disabled --}}
                            <input type="hidden" name="role_ids[]" value="{{ $r->id }}">
                        @endif
                        <span class="text-sm text-slate-800">{{ $r->name }}</span>
                        @if ($lockSuper) <span class="text-[10px] text-amber-700">locked (self)</span> @endif
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('settings.users.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $user->exists ? 'Save changes' : 'Create user' }}</button>
        </div>
    </form>
@endsection
