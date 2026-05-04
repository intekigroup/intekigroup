@php
    /**
     * Pass:
     *   $streamSubject — the model instance (Client, Invoice, Project, …)
     *   $streamLimit   — optional row cap (default 30)
     */
    $events = app(\App\Services\ActivityStreamService::class)->build($streamSubject, $streamLimit ?? 30);

    $kindChip = [
        'audit'   => 'bg-slate-100 text-slate-700',
        'comm'    => 'bg-violet-50 text-violet-700',
        'task'    => 'bg-sky-50 text-sky-700',
        'payment' => 'bg-emerald-50 text-emerald-700',
        'receipt' => 'bg-amber-50 text-amber-700',
    ];
@endphp

<div class="card card-pad">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-base font-semibold">Activity timeline</h2>
        <span class="text-xs text-slate-500">{{ $events->count() }} events</span>
    </div>

    @if ($events->isEmpty())
        <p class="text-sm text-slate-500">No activity recorded yet.</p>
    @else
        <ol class="relative border-l border-surface-border ml-2 space-y-4">
            @foreach ($events as $e)
                <li class="ml-4">
                    <span class="absolute -left-1.5 mt-1 w-3 h-3 rounded-full bg-white border-2 border-slate-300"></span>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="badge {{ $kindChip[$e['kind']] ?? '' }} !text-[10px]">{{ $e['kind'] }}</span>
                        <span class="text-sm font-medium text-slate-800">
                            @if ($e['link'])
                                <a href="{{ $e['link'] }}" class="hover:text-inteki-700">{{ $e['title'] }}</a>
                            @else
                                {{ $e['title'] }}
                            @endif
                        </span>
                        <span class="text-xs text-slate-500 ml-auto">{{ optional($e['when'])->diffForHumans() }}</span>
                    </div>
                    @if ($e['body'])
                        <div class="text-xs text-slate-600 mt-1">{{ $e['body'] }}</div>
                    @endif
                    <div class="text-xs text-slate-500 mt-0.5">by {{ $e['actor'] }}</div>
                </li>
            @endforeach
        </ol>
    @endif
</div>
