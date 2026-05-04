@extends('layouts.app')

@section('title', 'Automation rules')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Automation</h1>
            <p class="text-sm text-slate-500">{{ $rules->total() }} rule(s) · runs daily and on demand</p>
        </div>
        @can('automation.create')
            <a href="{{ route('automation.create') }}" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                New rule
            </a>
        @endcan
    </div>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Brand</th>
                    <th>Trigger</th>
                    <th>Action</th>
                    <th>Last run</th>
                    <th>Runs</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rules as $r)
                    <tr>
                        <td>
                            <div class="font-medium text-slate-800">
                                <a href="{{ route('automation.show', $r) }}" class="hover:underline">{{ $r->name }}</a>
                            </div>
                            @if ($r->description)
                                <div class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($r->description, 80) }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($r->brand)
                                <span class="badge bg-slate-50 text-slate-700">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $r->brand->color }}"></span>
                                    {{ $r->brand->name }}
                                </span>
                            @else
                                <span class="text-slate-400">All brands</span>
                            @endif
                        </td>
                        <td><span class="badge bg-amber-50 text-amber-700">{{ $triggers[$r->trigger] ?? $r->trigger }}</span></td>
                        <td><span class="badge bg-violet-50 text-violet-700">{{ $actions[$r->action] ?? $r->action }}</span></td>
                        <td class="text-xs text-slate-600">{{ $r->last_run_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td class="text-slate-700">{{ $r->run_count }}</td>
                        <td>
                            @if ($r->is_active)
                                <span class="badge bg-emerald-50 text-emerald-700">Active</span>
                            @else
                                <span class="badge bg-slate-100 text-slate-600">Inactive</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ route('automation.show', $r) }}" class="text-sm text-inteki-700 hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500 text-sm">No automation rules yet. Create one to get started.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($rules as $r)
            <a href="{{ route('automation.show', $r) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $r->name }}</div>
                    @if ($r->is_active)
                        <span class="badge bg-emerald-50 text-emerald-700">Active</span>
                    @else
                        <span class="badge bg-slate-100 text-slate-600">Inactive</span>
                    @endif
                </div>
                <div class="text-xs text-slate-500">{{ $triggers[$r->trigger] ?? $r->trigger }} → {{ $actions[$r->action] ?? $r->action }}</div>
                <div class="text-xs text-slate-500 mt-1">Last run: {{ $r->last_run_at?->format('Y-m-d H:i') ?? '—' }} · {{ $r->run_count }} runs</div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No automation rules yet.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $rules->links() }}</div>
@endsection
