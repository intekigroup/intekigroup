@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
    <div class="max-w-md mx-auto py-10">
        <div class="card card-pad space-y-4">
            <div>
                <h1 class="text-xl font-semibold">Reset your password</h1>
                <p class="text-sm text-slate-500">Choose a new password (min 10 chars, mixed case, number).</p>
            </div>

            @if ($errors->any())
                <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
                    <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label class="text-sm text-slate-600">Email</label>
                    <input type="email" name="email" value="{{ old('email', $email) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">New password</label>
                    <input type="password" name="password" class="input" required autofocus autocomplete="new-password">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Confirm new password</label>
                    <input type="password" name="password_confirmation" class="input" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn-primary w-full">Reset password</button>
            </form>
        </div>
    </div>
@endsection
