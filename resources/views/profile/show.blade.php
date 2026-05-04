@extends('layouts.app')

@section('title', 'My profile')

@section('content')
    @php $user = auth()->user(); @endphp

    <div class="mb-5">
        <h1 class="text-xl sm:text-2xl">My profile</h1>
        <p class="text-sm text-slate-500">Update your name, avatar and password. Brand and role assignments are managed by an administrator.</p>
    </div>

    @if (session('success'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card card-pad space-y-4">
            @csrf @method('PUT')
            <h2 class="text-base font-semibold">Identity</h2>

            <div class="flex items-center gap-4">
                @if ($user->avatar_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar_path) }}" class="w-16 h-16 rounded-full object-cover">
                @else
                    <div class="w-16 h-16 rounded-full bg-inteki-600 text-white grid place-items-center text-lg font-semibold">{{ $user->initials() }}</div>
                @endif
                <div class="flex-1">
                    <label class="text-sm text-slate-600">Avatar (image, max 2 MB)</label>
                    <input type="file" name="avatar" accept="image/*" class="input">
                </div>
            </div>

            <div>
                <label class="text-sm text-slate-600">Full name *</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="input" required>
            </div>
            <div>
                <label class="text-sm text-slate-600">Email</label>
                <input type="email" value="{{ $user->email }}" class="input" disabled>
                <p class="text-xs text-slate-500 mt-1">Contact an administrator to change your email.</p>
            </div>
            <div>
                <label class="text-sm text-slate-600">Phone</label>
                <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="input">
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-primary">Save profile</button>
            </div>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="card card-pad space-y-4">
            @csrf @method('PUT')
            <h2 class="text-base font-semibold">Change password</h2>
            <div>
                <label class="text-sm text-slate-600">Current password *</label>
                <input type="password" name="current_password" class="input" required autocomplete="current-password">
            </div>
            <div>
                <label class="text-sm text-slate-600">New password *</label>
                <input type="password" name="password" class="input" required autocomplete="new-password">
                <p class="text-xs text-slate-500 mt-1">Min 10 chars · upper + lower + number.</p>
            </div>
            <div>
                <label class="text-sm text-slate-600">Confirm new password *</label>
                <input type="password" name="password_confirmation" class="input" required autocomplete="new-password">
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-primary">Change password</button>
            </div>
        </form>
    </div>

    <div class="mt-5">
        <a href="{{ route('notifications.preferences') }}" class="btn-secondary">Notification preferences →</a>
    </div>
@endsection
