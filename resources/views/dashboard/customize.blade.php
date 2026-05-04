@extends('layouts.app')

@section('title', 'Customize dashboard')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('dashboard') }}" class="ico-btn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
        <div>
            <h1 class="text-xl sm:text-2xl">Customize dashboard</h1>
            <p class="text-sm text-slate-500">Toggle which widgets you want to see. Stored per user.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('dashboard.customize.save') }}" class="space-y-4">
        @csrf
        <div class="card card-pad space-y-2">
            @foreach ($widgets as $key => $label)
                <label class="flex items-center justify-between gap-3 py-2 border-b border-surface-border last:border-0">
                    <span>
                        <span class="text-sm font-medium text-slate-800">{{ $label }}</span>
                        <span class="block text-xs text-slate-500 font-mono">{{ $key }}</span>
                    </span>
                    {{-- Visible if NOT in hidden array --}}
                    <input type="hidden" name="visible[{{ $key }}]" value="1">
                    <input type="checkbox" name="hidden[]" value="{{ $key }}"
                           @checked(in_array($key, $hidden, true))
                           class="w-5 h-5">
                </label>
            @endforeach
            <p class="text-xs text-slate-500 mt-2">Tick a row to <strong>hide</strong> that widget. Untick to show.</p>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('dashboard') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Save layout</button>
        </div>
    </form>
@endsection
