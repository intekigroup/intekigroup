@extends('layouts.app')

@section('title', 'Message #' . $message->id)

@php
    $statusChip = [
        'queued'    => 'bg-slate-100 text-slate-700',
        'sent'      => 'bg-sky-50 text-sky-700',
        'delivered' => 'bg-indigo-50 text-indigo-700',
        'read'      => 'bg-emerald-50 text-emerald-700',
        'failed'    => 'bg-red-50 text-red-700',
        'replied'   => 'bg-violet-50 text-violet-700',
    ];
@endphp

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('communications.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl">Message #{{ $message->id }}</h1>
            <p class="text-sm text-slate-500">
                {{ $channels[$message->channel] ?? $message->channel }} ·
                {{ ucfirst($message->direction) }}bound ·
                {{ ($message->sent_at ?? $message->created_at)?->format('Y-m-d H:i') }}
            </p>
        </div>
        <span class="badge {{ $statusChip[$message->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $statuses[$message->status] ?? $message->status }}</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            <div class="card card-pad">
                <div class="text-xs uppercase tracking-wide text-slate-500 mb-1">Body</div>
                @if ($message->subject)
                    <div class="font-medium text-slate-800 mb-2">{{ $message->subject }}</div>
                @endif
                <div class="text-sm text-slate-800 whitespace-pre-wrap">{{ $message->body }}</div>
            </div>

            @if ($message->error_reason)
                <div class="card card-pad bg-red-50 border-red-200">
                    <div class="text-xs uppercase tracking-wide text-red-700 mb-1">Failure reason</div>
                    <div class="text-sm text-red-800">{{ $message->error_reason }}</div>
                </div>
            @endif

            @if (in_array($message->status, ['queued','failed']) && $message->direction === 'out')
                @can('communication.send')
                    <div class="card card-pad space-y-2 border-emerald-200 bg-emerald-50">
                        <h2 class="text-base font-semibold text-emerald-900">Send now</h2>
                        <p class="text-xs text-emerald-800">Dispatches via the {{ $message->channel }} channel and updates status. Email uses the configured MAIL_MAILER.</p>
                        <form method="POST" action="{{ route('communications.send', $message) }}">
                            @csrf
                            <button type="submit" class="btn-primary">Send {{ $message->channel }}</button>
                        </form>
                    </div>
                @endcan
            @endif

            @can('communication.edit')
                <div class="card card-pad space-y-3">
                    <h2 class="text-base font-semibold">Update status</h2>
                    <form method="POST" action="{{ route('communications.markStatus', $message) }}" class="flex flex-wrap gap-2">
                        @csrf
                        @foreach (['sent','delivered','read','replied'] as $st)
                            <button type="submit" name="status" value="{{ $st }}" class="btn-secondary !h-9">Mark {{ $st }}</button>
                        @endforeach
                    </form>
                    <form method="POST" action="{{ route('communications.markStatus', $message) }}" class="flex items-end gap-2">
                        @csrf
                        <input type="hidden" name="status" value="failed">
                        <div class="flex-1">
                            <label class="text-xs text-slate-500">Failure reason</label>
                            <input type="text" name="error_reason" class="input" placeholder="Recipient not on WhatsApp, etc.">
                        </div>
                        <button type="submit" class="btn-secondary !h-9 text-red-700">Mark failed</button>
                    </form>
                </div>
            @endcan
        </div>

        <aside class="space-y-4">
            <div class="card card-pad space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">Channel</span><span>{{ $channels[$message->channel] ?? $message->channel }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Type</span><span>{{ $types[$message->message_type] ?? $message->message_type }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Direction</span><span>{{ ucfirst($message->direction) }}bound</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Recipient</span><span class="text-right break-all">{{ $message->recipient ?? '—' }}</span></div>
                @if ($message->template)
                    <div class="flex justify-between"><span class="text-slate-500">Template</span><span class="font-mono text-xs">{{ $message->template }}</span></div>
                @endif
                <div class="flex justify-between"><span class="text-slate-500">Cost</span><span>TZS {{ number_format((float) $message->cost, 4) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Sent at</span><span>{{ optional($message->sent_at)->format('Y-m-d H:i') ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Created</span><span>{{ $message->created_at?->format('Y-m-d H:i') }}</span></div>
            </div>

            <div class="card card-pad space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">Brand</span>
                    <span class="badge bg-slate-50 text-slate-700">
                        <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $message->brand?->color ?? '#94a3b8' }}"></span>
                        {{ $message->brand?->name ?? '—' }}
                    </span>
                </div>
                <div class="flex justify-between"><span class="text-slate-500">Client</span><span>{{ $message->client?->name ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Logged by</span><span>{{ $message->user?->name ?? '—' }}</span></div>
            </div>

            @can('communication.delete')
                <form method="POST" action="{{ route('communications.destroy', $message) }}" onsubmit="return confirm('Remove this message from the log?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-secondary w-full text-red-700">Delete from log</button>
                </form>
            @endcan
        </aside>
    </div>
@endsection
