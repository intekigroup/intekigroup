@extends('layouts.app')

@section('title', 'WhatsApp Inbox')

@php
    $statusPill = [
        'queued'    => 'bg-slate-100 text-slate-600',
        'sent'      => 'bg-sky-50 text-sky-700',
        'delivered' => 'bg-emerald-50 text-emerald-700',
        'read'      => 'bg-emerald-50 text-emerald-700',
        'failed'    => 'bg-red-50 text-red-700',
        'replied'   => 'bg-violet-50 text-violet-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-4">
        <div>
            <h1 class="text-xl sm:text-2xl">WhatsApp Inbox</h1>
            <p class="text-sm text-slate-500">Active conversations grouped over a 24h rolling window. Bot replies appear without a user; manual replies show your name.</p>
        </div>
        <form method="GET" class="flex items-center gap-2">
            <select name="brand_id" class="input !h-10 !w-40" onchange="this.form.submit()">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected((string)$brandId === (string)$b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
            <select name="filter" class="input !h-10 !w-36" onchange="this.form.submit()">
                <option value="open"    @selected($filter === 'open')>Open</option>
                <option value="unread"  @selected($filter === 'unread')>Unread</option>
                <option value="bot_off" @selected($filter === 'bot_off')>Bot paused</option>
                <option value="all"     @selected($filter === 'all')>All</option>
            </select>
        </form>
    </div>

    @if (session('success'))
        <div class="card card-pad mb-3 bg-emerald-50 border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    @php
        $inboxVersion = $rows->isNotEmpty()
            ? $rows->max(fn ($r) => $r->last?->id) . '-' . $rows->where('last.read_at', null)->count()
            : '0-0';
    @endphp
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4" style="min-height: 70vh;" data-inbox-version="{{ $inboxVersion }}">
        {{-- LEFT: conversation list --}}
        <aside class="lg:col-span-4 card overflow-hidden flex flex-col" style="max-height: 78vh;">
            <div class="px-3 py-2 border-b border-surface-border text-xs uppercase tracking-wide text-slate-500">
                {{ $rows->count() }} conversation{{ $rows->count() === 1 ? '' : 's' }}
            </div>
            <div class="flex-1 overflow-y-auto divide-y divide-surface-border">
                @forelse ($rows as $r)
                    @php $isActive = $activeConv && $r->conversation_id === $activeConv->conversation_id; @endphp
                    <a href="{{ route('inbox.whatsapp.show', ['conversationId' => $r->conversation_id, 'filter' => $filter, 'brand_id' => $brandId]) }}"
                       class="block px-3 py-3 hover:bg-slate-50 {{ $isActive ? 'bg-slate-50' : '' }} {{ $r->last->direction === 'in' && ! $r->last->read_at ? 'border-l-4 border-l-inteki-600' : '' }}">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color:{{ $r->brand_color }}"></span>
                                <span class="text-sm font-medium truncate">{{ $r->client_name }}</span>
                            </div>
                            <span class="text-[11px] text-slate-400 flex-shrink-0">{{ $r->last->created_at?->diffForHumans(null, true) }}</span>
                        </div>
                        <div class="text-xs text-slate-500 mt-1 truncate">
                            <span class="text-slate-400">{{ $r->last->direction === 'in' ? '←' : '→' }}</span> {{ \Illuminate\Support\Str::limit((string) $r->last->body, 80) }}
                        </div>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="text-[10px] text-slate-400 font-mono">{{ $r->phone }}</span>
                            @if ($r->is_handed_off)
                                <span class="badge bg-amber-50 text-amber-700 !text-[10px]">Bot paused</span>
                            @endif
                            @if ($r->last->direction === 'in' && ! $r->last->read_at)
                                <span class="badge bg-inteki-50 text-inteki-700 !text-[10px]">New</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="px-3 py-10 text-center text-sm text-slate-400">No conversations yet.</div>
                @endforelse
            </div>
        </aside>

        {{-- RIGHT: thread + reply --}}
        <section class="lg:col-span-8 flex flex-col" style="max-height: 78vh;">
            @if (! $activeConv)
                <div class="card card-pad flex-1 flex items-center justify-center text-slate-500 text-sm">
                    Select a conversation to view the thread.
                </div>
            @else
                <div class="card overflow-hidden flex flex-col flex-1">
                    {{-- Thread header --}}
                    <div class="px-4 py-3 border-b border-surface-border flex items-center justify-between gap-3">
                        <div>
                            <div class="font-medium text-slate-800">{{ $activeConv->client_name }}</div>
                            <div class="text-xs text-slate-500"><span class="font-mono">{{ $activeConv->phone }}</span> · {{ $activeConv->brand_name }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($activeConv->is_handed_off)
                                <span class="badge bg-amber-50 text-amber-700">Bot paused</span>
                            @else
                                <span class="badge bg-emerald-50 text-emerald-700">Bot active</span>
                            @endif
                            <form method="POST" action="{{ route('inbox.whatsapp.toggleBot', ['conversationId' => $activeConv->conversation_id]) }}">
                                @csrf
                                <button type="submit" class="btn-secondary !h-9">{{ $activeConv->is_handed_off ? 'Resume bot' : 'Pause bot 6h' }}</button>
                            </form>
                        </div>
                    </div>

                    {{-- Messages --}}
                    <div class="flex-1 overflow-y-auto px-4 py-3 space-y-3 bg-slate-50">
                        @foreach ($thread as $m)
                            @php $isOut = $m->direction === 'out'; @endphp
                            <div class="flex {{ $isOut ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-[80%] rounded-2xl px-3 py-2 text-sm {{ $isOut ? 'bg-inteki-600 text-white' : 'bg-white border border-slate-200 text-slate-800' }}">
                                    @if ($m->media_type && $m->media_url)
                                        @if ($m->media_type === 'image')
                                            <img src="{{ $m->media_url }}" alt="{{ $m->media_type }}" class="rounded mb-1 max-w-full h-auto" style="max-height:240px;">
                                        @else
                                            <a href="{{ $m->media_url }}" target="_blank" class="block underline mb-1">[{{ $m->media_type }}] open</a>
                                        @endif
                                    @endif
                                    <div class="whitespace-pre-wrap">{{ $m->body }}</div>
                                    @if ($m->attachments && $m->attachments->isNotEmpty())
                                        <div class="mt-2 space-y-1">
                                            @foreach ($m->attachments as $a)
                                                <a href="{{ \Storage::disk($a->disk)->url($a->path) }}" target="_blank"
                                                   class="text-xs underline {{ $isOut ? 'text-inteki-100' : 'text-inteki-700' }}">{{ $a->original_name ?? 'attachment' }}</a>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div class="text-[10px] mt-1 {{ $isOut ? 'text-inteki-100' : 'text-slate-400' }}">
                                        {{ $m->created_at?->format('d M H:i') }}
                                        @if ($isOut)
                                            · <span class="px-1 rounded {{ $statusPill[$m->status] ?? 'bg-slate-200' }}">{{ $m->status }}</span>
                                            @if ($m->user_id) · {{ $m->user?->name }} @else · bot @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Reply box --}}
                    <form method="POST" action="{{ route('inbox.whatsapp.reply', ['conversationId' => $activeConv->conversation_id]) }}"
                          class="border-t border-surface-border p-3 flex items-end gap-2">
                        @csrf
                        <textarea name="body" rows="2" required maxlength="4000"
                                  class="input !h-auto flex-1 resize-y"
                                  placeholder="Type a reply…"></textarea>
                        <button type="submit" class="btn-primary !h-10">Send</button>
                    </form>
                </div>
            @endif
        </section>
    </div>

    <script>
        (() => {
            // Lightweight 15s polling: if the visible page header (latest message id) changes, soft-reload.
            // Skips when the user is typing a reply or the tab is hidden.
            const pollUrl = window.location.href;
            const headerKey = document.querySelector('[data-inbox-version]')?.getAttribute('data-inbox-version') || '';
            const interval = 15000;

            let lastSeen = headerKey;

            async function tick() {
                if (document.hidden) return;
                const replyBox = document.querySelector('textarea[name="body"]');
                if (replyBox && document.activeElement === replyBox && replyBox.value.length > 0) return;

                try {
                    const r = await fetch(pollUrl, { headers: { 'Accept': 'text/html' }, cache: 'no-store' });
                    if (!r.ok) return;
                    const html = await r.text();
                    const m = html.match(/data-inbox-version="([^"]+)"/);
                    if (m && m[1] && m[1] !== lastSeen) {
                        window.location.reload();
                    }
                } catch (e) { /* swallow — try again next tick */ }
            }

            setInterval(tick, interval);
        })();
    </script>
@endsection
