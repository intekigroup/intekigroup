@php
    /**
     * Pass:
     *   $activitySubject   — the model instance to look up audit_logs for
     *   $activityLimit     — optional row cap (default 8)
     */
    $limit   = $activityLimit ?? 8;
    $entries = \App\Models\AuditLog::with('user:id,name')
        ->where('subject_type', $activitySubject::class)
        ->where('subject_id',   $activitySubject->id)
        ->latest('id')
        ->limit($limit)
        ->get();

    $actionChip = [
        'created'       => 'bg-emerald-50 text-emerald-700',
        'updated'       => 'bg-sky-50 text-sky-700',
        'deleted'       => 'bg-amber-50 text-amber-700',
        'force_deleted' => 'bg-red-50 text-red-700',
        'restored'      => 'bg-violet-50 text-violet-700',
    ];
@endphp

<div class="card card-pad">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-base font-semibold">Recent activity</h2>
        @can('audit.view')
            <a href="{{ route('audit.index', ['subject_type' => $activitySubject::class]) }}" class="text-xs text-inteki-700 hover:underline">View all</a>
        @endcan
    </div>

    @if ($entries->isEmpty())
        <p class="text-sm text-slate-500">No activity recorded yet.</p>
    @else
        <ul class="space-y-3">
            @foreach ($entries as $a)
                <li class="text-sm">
                    <div class="flex items-center gap-2">
                        <span class="badge {{ $actionChip[$a->action] ?? 'bg-slate-100 text-slate-700' }} !text-xs">{{ $a->action }}</span>
                        <span class="text-slate-700">{{ $a->user?->name ?? 'System' }}</span>
                        <span class="text-xs text-slate-500 ml-auto">{{ $a->created_at?->diffForHumans() }}</span>
                    </div>
                    @if (is_array($a->changes) && count($a->changes) && $a->action === 'updated')
                        <ul class="mt-1 ml-1 text-xs text-slate-600 space-y-0.5">
                            @foreach (collect($a->changes)->take(4) as $field => $diff)
                                <li class="flex items-baseline gap-1 flex-wrap">
                                    <span class="text-slate-500">{{ $field }}:</span>
                                    @if (is_array($diff) && array_key_exists('from', $diff))
                                        <span class="text-red-700 line-through">{{ \Illuminate\Support\Str::limit((string) (is_scalar($diff['from']) ? $diff['from'] : json_encode($diff['from'])), 32) ?: 'null' }}</span>
                                        <span class="text-slate-400">→</span>
                                        <span class="text-emerald-700">{{ \Illuminate\Support\Str::limit((string) (is_scalar($diff['to']) ? $diff['to'] : json_encode($diff['to'])), 32) ?: 'null' }}</span>
                                    @else
                                        <span class="text-slate-700">{{ \Illuminate\Support\Str::limit((string) (is_scalar($diff) ? $diff : json_encode($diff)), 60) }}</span>
                                    @endif
                                </li>
                            @endforeach
                            @if (count($a->changes) > 4)
                                <li class="text-slate-400">…and {{ count($a->changes) - 4 }} more</li>
                            @endif
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
