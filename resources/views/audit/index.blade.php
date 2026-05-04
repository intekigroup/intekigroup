@extends('layouts.app')

@section('title', 'Audit log')

@php
    $actionChip = [
        'created'       => 'bg-emerald-50 text-emerald-700',
        'updated'       => 'bg-sky-50 text-sky-700',
        'deleted'       => 'bg-amber-50 text-amber-700',
        'force_deleted' => 'bg-red-50 text-red-700',
        'restored'      => 'bg-violet-50 text-violet-700',
    ];
@endphp

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Audit log</h1>
            <p class="text-sm text-slate-500">Every create / update / delete on key records, with field-level diffs.</p>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
        <div class="card card-pad"><div class="text-xs text-slate-500">Today</div><div class="text-lg font-semibold">{{ number_format($kpis['total_today']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Last 7 days</div><div class="text-lg font-semibold">{{ number_format($kpis['total_week']) }}</div></div>
        <div class="card card-pad"><div class="text-xs text-slate-500">Active users (7d)</div><div class="text-lg font-semibold">{{ number_format($kpis['unique_users']) }}</div></div>
        <div class="card card-pad">
            <div class="text-xs text-slate-500 mb-1">Top modules (7d)</div>
            @if ($kpis['top_modules']->isEmpty())
                <div class="text-sm text-slate-500">—</div>
            @else
                <div class="text-xs space-y-0.5">
                    @foreach ($kpis['top_modules'] as $row)
                        <div class="flex justify-between"><span class="text-slate-700">{{ $row->module }}</span><span class="font-mono">{{ $row->c }}</span></div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">User</label>
            <select name="user_id" class="select">
                <option value="">Anyone</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected($filters['userId'] == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Module</label>
            <select name="module" class="select">
                <option value="">All</option>
                @foreach ($modules as $m)
                    <option value="{{ $m }}" @selected($filters['module'] === $m)>{{ $m }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Action</label>
            <select name="action" class="select">
                <option value="">All</option>
                @foreach ($actions as $a)
                    <option value="{{ $a }}" @selected($filters['action'] === $a)>{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Subject type</label>
            <select name="subject_type" class="select">
                <option value="">All</option>
                @foreach ($subjects as $s)
                    <option value="{{ $s }}" @selected($filters['subject'] === $s)>{{ class_basename($s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">From</label>
            <input type="date" name="from" value="{{ $filters['from'] }}" class="input">
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">To</label>
            <input type="date" name="to" value="{{ $filters['to'] }}" class="input">
        </div>
        <div class="sm:col-span-6 flex items-end">
            <a href="{{ route('audit.index') }}" class="btn-secondary">Clear filters</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>User</th>
                    <th>Module</th>
                    <th>Action</th>
                    <th>Subject</th>
                    <th>Changes</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr class="align-top">
                        <td class="text-xs text-slate-600 whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="text-sm">{{ $log->user?->name ?? '—' }}</td>
                        <td><span class="badge bg-slate-50 text-slate-700">{{ $log->module ?? '—' }}</span></td>
                        <td><span class="badge {{ $actionChip[$log->action] ?? 'bg-slate-100 text-slate-700' }}">{{ $log->action }}</span></td>
                        <td class="text-xs">
                            <div class="font-mono text-slate-700">{{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</div>
                        </td>
                        <td class="text-xs max-w-[24rem]">
                            @if (is_array($log->changes) && count($log->changes))
                                <ul class="space-y-0.5">
                                    @foreach ($log->changes as $field => $diff)
                                        <li class="flex items-baseline gap-1">
                                            <span class="text-slate-500">{{ $field }}:</span>
                                            @if (is_array($diff) && array_key_exists('from', $diff))
                                                <span class="text-red-700 line-through">{{ \Illuminate\Support\Str::limit((string) (is_scalar($diff['from']) ? $diff['from'] : json_encode($diff['from'])), 40) ?: 'null' }}</span>
                                                <span class="text-slate-400">→</span>
                                                <span class="text-emerald-700">{{ \Illuminate\Support\Str::limit((string) (is_scalar($diff['to']) ? $diff['to'] : json_encode($diff['to'])), 40) ?: 'null' }}</span>
                                            @else
                                                <span class="text-slate-700">{{ \Illuminate\Support\Str::limit((string) (is_scalar($diff) ? $diff : json_encode($diff)), 40) }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="text-xs text-slate-500 font-mono">{{ $log->ip ?? '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500 text-sm">No audit entries match the filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($logs as $log)
            <div class="card card-pad text-sm">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <span class="badge {{ $actionChip[$log->action] ?? '' }}">{{ $log->action }}</span>
                    <span class="text-xs text-slate-500">{{ $log->created_at->format('M d H:i') }}</span>
                </div>
                <div class="text-slate-800">{{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</div>
                <div class="text-xs text-slate-500">{{ $log->user?->name ?? '—' }} · {{ $log->module }}</div>
            </div>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No audit entries match the filters.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
