@extends('layouts.app')

@section('title', 'Notification preferences')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Notification preferences</h1>
            <p class="text-sm text-slate-500">Choose how you want to be notified for each event type.</p>
        </div>
        <a href="{{ route('notifications.index') }}" class="btn-secondary">Back to inbox</a>
    </div>

    @if (session('success'))
        <div class="card card-pad mb-4 bg-emerald-50 border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('notifications.preferences.save') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="card overflow-hidden">
            <div class="px-5 py-3 border-b border-surface-border bg-slate-50">
                <h2 class="text-sm font-semibold text-slate-800">Channels per event</h2>
                <p class="text-xs text-slate-500">Default is "In-app only" if you haven't picked yet.</p>
            </div>
            <table class="w-full text-sm">
                <thead class="text-xs uppercase text-slate-500 bg-slate-50 border-b border-surface-border">
                    <tr>
                        <th class="text-left px-5 py-2">Event</th>
                        <th class="text-left px-5 py-2 w-56">Delivery channel</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-border">
                    @foreach ($types as $key => $label)
                        @php $current = $prefs['channels'][$key] ?? 'in_app'; @endphp
                        <tr>
                            <td class="px-5 py-3">
                                <div class="font-medium text-slate-800">{{ $label }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $key }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <select name="channels[{{ $key }}]" class="input">
                                    @foreach ($channels as $val => $cLabel)
                                        <option value="{{ $val }}" {{ $current === $val ? 'selected' : '' }}>{{ $cLabel }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card card-pad">
            <h2 class="text-sm font-semibold text-slate-800">Quiet hours</h2>
            <p class="text-xs text-slate-500 mb-3">Notifications are dropped silently inside this window. Leave both blank to disable. Window may wrap past midnight (e.g. 22:00 → 06:00).</p>
            <div class="grid grid-cols-2 gap-3 max-w-sm">
                <div>
                    <label class="block text-xs text-slate-500 mb-1">From</label>
                    <input type="time" name="quiet_from" value="{{ $prefs['quiet_from'] }}" class="input">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">To</label>
                    <input type="time" name="quiet_to" value="{{ $prefs['quiet_to'] }}" class="input">
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary">Save preferences</button>
        </div>
    </form>
@endsection
