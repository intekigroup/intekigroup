@php
    $currentView = $filters['view'] ?? 'list';
    $listQs  = http_build_query(array_merge(request()->query(), ['view' => 'list']));
    $boardQs = http_build_query(array_merge(request()->query(), ['view' => 'board']));
@endphp

<div class="flex items-end justify-between flex-wrap gap-3 mb-4">
    <div>
        <h1 class="text-xl sm:text-2xl">Tasks</h1>
        <p class="text-sm text-slate-500">
            {{ $kpis['open'] }} open · {{ $kpis['in_progress'] }} in progress ·
            <span class="text-amber-700">{{ $kpis['due_today'] }} due today</span> ·
            <span class="text-red-700">{{ $kpis['overdue'] }} overdue</span>
        </p>
    </div>
    <div class="flex items-center gap-2">
        <div class="inline-flex rounded-lg border border-surface-border overflow-hidden">
            <a href="?{{ $listQs }}" class="px-3 py-1.5 text-sm {{ $currentView === 'list' ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-50' }}">List</a>
            <a href="?{{ $boardQs }}" class="px-3 py-1.5 text-sm {{ $currentView === 'board' ? 'bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-50' }}">Board</a>
        </div>
        @can('task.create')
            <a href="{{ route('tasks.create') }}" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                New task
            </a>
        @endcan
    </div>
</div>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
    <div class="card card-pad"><div class="text-xs text-slate-500">Open</div><div class="text-lg font-semibold">{{ $kpis['open'] }}</div></div>
    <div class="card card-pad"><div class="text-xs text-slate-500">In progress</div><div class="text-lg font-semibold">{{ $kpis['in_progress'] }}</div></div>
    <div class="card card-pad"><div class="text-xs text-slate-500">Due today</div><div class="text-lg font-semibold text-amber-700">{{ $kpis['due_today'] }}</div></div>
    <div class="card card-pad"><div class="text-xs text-slate-500">Overdue</div><div class="text-lg font-semibold text-red-700">{{ $kpis['overdue'] }}</div></div>
</div>
