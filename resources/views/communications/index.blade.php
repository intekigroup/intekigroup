@extends('layouts.app')

@section('title', 'Communications')

@php
    $channelChip = [
        'whatsapp' => ['bg' => 'bg-emerald-50',  'text' => 'text-emerald-700', 'icon' => 'envelope'],
        'sms'      => ['bg' => 'bg-sky-50',      'text' => 'text-sky-700',     'icon' => 'envelope'],
        'email'    => ['bg' => 'bg-violet-50',   'text' => 'text-violet-700',  'icon' => 'envelope'],
        'call'     => ['bg' => 'bg-amber-50',    'text' => 'text-amber-700',   'icon' => 'envelope'],
        'internal' => ['bg' => 'bg-slate-100',   'text' => 'text-slate-700',   'icon' => 'envelope'],
    ];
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
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Communications</h1>
            <p class="text-sm text-slate-500">{{ $messages->total() }} messages logged across WhatsApp, SMS, email, calls and internal notes</p>
        </div>
        @can('communication.create')
            <a href="{{ route('communications.create') }}" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                Log message
            </a>
        @endcan
    </div>

    {{-- KPI strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Total</div><div class="text-lg font-semibold">{{ number_format($kpis['total']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Sent</div><div class="text-lg font-semibold text-emerald-700">{{ number_format($kpis['sent']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Failed</div><div class="text-lg font-semibold text-red-700">{{ number_format($kpis['failed']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">WhatsApp</div><div class="text-lg font-semibold">{{ number_format($kpis['whatsapp']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">SMS</div><div class="text-lg font-semibold">{{ number_format($kpis['sms']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Cost</div><div class="text-lg font-semibold">TZS {{ number_format($kpis['cost_sum'], 2) }}</div></div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-4">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Recipient, subject, body…" class="input">
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Channel</label>
            <select name="channel" class="select">
                <option value="">Any</option>
                @foreach ($channels as $key => $label)
                    <option value="{{ $key }}" @selected($filters['channel'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Direction</label>
            <select name="direction" class="select">
                <option value="">Both</option>
                <option value="out" @selected($filters['direction'] === 'out')>Outbound</option>
                <option value="in"  @selected($filters['direction'] === 'in')>Inbound</option>
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">Any</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('communications.index') }}" class="btn-secondary">Clear</a>
        </div>
        <div class="sm:col-span-12">
            <label class="text-xs text-slate-500">Brand</label>
            <select name="brand_id" class="select">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brandId'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
    </form>

    {{-- Desktop table --}}
    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Channel</th>
                    <th>Dir</th>
                    <th>Recipient / Client</th>
                    <th>Preview</th>
                    <th>Brand</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($messages as $m)
                    <tr>
                        <td class="text-xs text-slate-600 whitespace-nowrap">{{ ($m->sent_at ?? $m->created_at)?->format('Y-m-d H:i') }}</td>
                        <td>
                            @php $cc = $channelChip[$m->channel] ?? $channelChip['internal']; @endphp
                            <span class="badge {{ $cc['bg'] }} {{ $cc['text'] }}">{{ $channels[$m->channel] ?? $m->channel }}</span>
                        </td>
                        <td>
                            @if ($m->direction === 'in')
                                <span class="badge bg-slate-50 text-slate-700">In</span>
                            @else
                                <span class="badge bg-slate-50 text-slate-700">Out</span>
                            @endif
                        </td>
                        <td>
                            <div class="text-slate-800 text-sm">{{ $m->recipient ?? '—' }}</div>
                            @if ($m->client)
                                <div class="text-xs text-slate-500">{{ $m->client->name }}</div>
                            @endif
                        </td>
                        <td class="max-w-[28rem]">
                            @if ($m->subject)
                                <div class="font-medium text-slate-800 truncate">{{ $m->subject }}</div>
                            @endif
                            <div class="text-sm text-slate-600 truncate">{{ \Illuminate\Support\Str::limit($m->body ?? '', 100) }}</div>
                        </td>
                        <td>
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $m->brand?->color ?? '#94a3b8' }}"></span>
                                {{ $m->brand?->name ?? '—' }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $statusChip[$m->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $statuses[$m->status] ?? $m->status }}</span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('communications.show', $m) }}" class="text-sm text-inteki-700 hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No messages logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile cards --}}
    <div class="md:hidden space-y-2">
        @forelse ($messages as $m)
            @php $cc = $channelChip[$m->channel] ?? $channelChip['internal']; @endphp
            <a href="{{ route('communications.show', $m) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <span class="badge {{ $cc['bg'] }} {{ $cc['text'] }}">{{ $channels[$m->channel] ?? $m->channel }}</span>
                    <span class="badge {{ $statusChip[$m->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $statuses[$m->status] ?? $m->status }}</span>
                </div>
                <div class="text-sm text-slate-800">{{ $m->recipient ?? '—' }} <span class="text-xs text-slate-500">· {{ $m->direction === 'in' ? 'in' : 'out' }}</span></div>
                @if ($m->subject)
                    <div class="text-sm font-medium text-slate-800 truncate">{{ $m->subject }}</div>
                @endif
                <div class="text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($m->body ?? '', 90) }}</div>
                <div class="text-xs text-slate-500 mt-1">{{ ($m->sent_at ?? $m->created_at)?->format('Y-m-d H:i') }} · {{ $m->brand?->name }}</div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No messages logged yet.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $messages->links() }}</div>
@endsection
