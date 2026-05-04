@extends('layouts.guest')

@section('title', 'Forgot password')

@section('content')
    <div class="max-w-md mx-auto py-10">
        <div class="card card-pad space-y-4">
            <div>
                <h1 class="text-xl font-semibold">Forgot your password?</h1>
                <p class="text-sm text-slate-500">Enter your email and we'll send a reset link.</p>
            </div>

            @if (session('success'))
                <div class="rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm px-4 py-3">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
                    <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="text-sm text-slate-600">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="input" required autofocus>
                </div>
                <button type="submit" class="btn-primary w-full">Send reset link</button>
            </form>

            <div class="text-center text-sm">
                <a href="{{ route('login') }}" class="text-inteki-700 hover:underline">Back to sign in</a>
            </div>
        </div>
    </div>
@endsection
