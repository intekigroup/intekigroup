@extends('layouts.app')

@section('title', $rule->name)

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('automation.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl">{{ $rule->name }}</h1>
            <p class="text-sm text-slate-500">{{ $rule->description ?: 'No description' }}</p>
        </div>
        @if ($rule->is_active)
            <span class="badge bg-emerald-50 text-emerald-700">Active</span>
        @else
            <span class="badge bg-slate-100 text-slate-600">Inactive</span>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 space-y-4">
            <div class="card card-pad space-y-3">
                <h2 class="text-base font-semibold">Rule definition</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div>
                        <div class="text-xs text-slate-500 uppercase tracking-wide">When (trigger)</div>
                        <div class="font-medium text-slate-800">{{ $triggers[$rule->trigger] ?? $rule->trigger }}</div>
                        @if (! empty($rule->trigger_config))
                            <pre class="mt-1 text-xs bg-slate-50 border border-surface-border rounded p-2 overflow-auto">{{ json_encode($rule->trigger_config, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</pre>
                        @endif
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 uppercase tracking-wide">Then (action)</div>
                        <div class="font-medium text-slate-800">{{ $actions[$rule->action] ?? $rule->action }}</div>
                        @if (! empty($rule->action_config))
                            <pre class="mt-1 text-xs bg-slate-50 border border-surface-border rounded p-2 overflow-auto">{{ json_encode($rule->action_config, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</pre>
                        @endif
                    </div>
                </div>
            </div>

            @can('automation.edit')
                <div class="card card-pad space-y-3">
                    <h2 class="text-base font-semibold">Run now</h2>
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('automation.runNow', $rule) }}">
                            @csrf
                            <input type="hidden" name="dry" value="1">
                            <button type="submit" class="btn-secondary !h-9">Dry run</button>
                        </form>
                        <form method="POST" action="{{ route('automation.runNow', $rule) }}" onsubmit="return confirm('Apply actions to all current candidates?');">
                            @csrf
                            <button type="submit" class="btn-primary !h-9">Run for real</button>
                        </form>
                    </div>
                    <p class="text-xs text-slate-500">Dry run reports candidates without writing anything. Real runs are deduplicated within a day for log_communication.</p>
                </div>
            @endcan

            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-2">Recent runs</h2>
                @if ($runs->isEmpty())
                    <p class="text-sm text-slate-500">No runs yet.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr><th>When</th><th class="text-right">Candidates</th><th class="text-right">Applied</th><th class="text-right">Skipped</th><th class="text-right">Failed</th><th>Summary</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($runs as $run)
                                    <tr>
                                        <td class="text-xs whitespace-nowrap">{{ $run->ran_at->format('Y-m-d H:i') }}</td>
                                        <td class="text-right">{{ $run->candidates }}</td>
                                        <td class="text-right text-emerald-700">{{ $run->applied }}</td>
                                        <td class="text-right text-slate-500">{{ $run->skipped }}</td>
                                        <td class="text-right text-red-700">{{ $run->failed }}</td>
                                        <td class="text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($run->summary, 200) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card card-pad space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">Brand scope</span><span>{{ $rule->brand?->name ?? 'All brands' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Created by</span><span>{{ $rule->createdBy?->name ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Last run</span><span>{{ $rule->last_run_at?->format('Y-m-d H:i') ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Total runs</span><span>{{ $rule->run_count }}</span></div>
            </div>
            @canany(['automation.edit','automation.delete'])
                <div class="card card-pad space-y-2">
                    @can('automation.edit')
                        <a href="{{ route('automation.edit', $rule) }}" class="btn-secondary w-full">Edit rule</a>
                    @endcan
                    @can('automation.delete')
                        <form method="POST" action="{{ route('automation.destroy', $rule) }}" onsubmit="return confirm('Delete this rule? Existing run history is removed.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-secondary w-full text-red-700">Delete rule</button>
                        </form>
                    @endcan
                </div>
            @endcanany
        </aside>
    </div>
@endsection
