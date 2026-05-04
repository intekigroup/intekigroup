@extends('layouts.app')

@section('title', 'Notifications')

@php
    $typeChip = [
        'task.assigned'   => 'bg-sky-50 text-sky-700',
        'task.due'        => 'bg-amber-50 text-amber-700',
        'task.completed'  => 'bg-emerald-50 text-emerald-700',
        'comm.inbound'    => 'bg-violet-50 text-violet-700',
        'payment.proof'   => 'bg-emerald-50 text-emerald-700',
        'expense.pending' => 'bg-amber-50 text-amber-700',
        'stock.low'       => 'bg-rose-50 text-rose-700',
        'system'          => 'bg-slate-100 text-slate-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Notifications</h1>
            <p class="text-sm text-slate-500">{{ $kpis['unread'] }} unread · {{ $kpis['total'] }} total</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="?filter=all"    class="btn-secondary {{ $filter === 'all' ? '!bg-slate-900 !text-white' : '' }}">All</a>
            <a href="?filter=unread" class="btn-secondary {{ $filter === 'unread' ? '!bg-slate-900 !text-white' : '' }}">Unread</a>
            <a href="{{ route('notifications.preferences') }}" class="btn-secondary">Preferences</a>
            @if ($kpis['unread'] > 0)
                <form method="POST" action="{{ route('notifications.readAll') }}">
                    @csrf
                    <button type="submit" class="btn-primary">Mark all read</button>
                </form>
            @endif
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="card card-pad text-center text-slate-500 text-sm">Nothing to show.</div>
    @else
        <div class="space-y-2">
            @foreach ($items as $n)
                <div class="card card-pad flex items-start gap-3 {{ $n->read_at ? 'opacity-70' : '' }}">
                    <span class="badge {{ $typeChip[$n->type] ?? 'bg-slate-100 text-slate-700' }} !text-[10px]">{{ $n->type }}</span>
                    <div class="flex-1">
                        <div class="font-medium text-slate-800">{{ $n->title }}</div>
                        @if ($n->body) <div class="text-sm text-slate-600">{{ $n->body }}</div> @endif
                        <div class="text-xs text-slate-500 mt-1">{{ $n->created_at?->diffForHumans() }}</div>
                    </div>
                    @if ($n->link)
                        <form method="POST" action="{{ route('notifications.read', $n) }}">
                            @csrf
                            <button type="submit" class="text-sm text-inteki-700 hover:underline">Open</button>
                        </form>
                    @elseif ($n->read_at === null)
                        <form method="POST" action="{{ route('notifications.read', $n) }}">
                            @csrf
                            <button type="submit" class="text-sm text-slate-500 hover:underline">Mark read</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-4">{{ $items->links() }}</div>
@endsection
