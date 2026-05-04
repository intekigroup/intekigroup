@extends('layouts.app')

@section('title', 'Roles & permissions')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl">Roles & permissions</h1>
            <p class="text-sm text-slate-500">{{ $roles->count() }} roles · {{ $permissionGroups->count() }} permission modules</p>
        </div>
        <form method="POST" action="{{ route('settings.roles.store') }}" class="flex items-end gap-2">
            @csrf
            <div>
                <label class="text-xs text-slate-500">New role name</label>
                <input type="text" name="name" class="input" placeholder="e.g. Brand Coordinator" required>
            </div>
            <button type="submit" class="btn-primary">Create</button>
        </form>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6 mb-6">
        <div class="card card-pad xl:col-span-2">
            <h2 class="text-base font-semibold mb-3">Roles</h2>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr><th>Role</th><th>Guard</th><th class="text-right">Permissions</th><th>Coverage</th><th class="text-right">Actions</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($roles as $r)
                            @php
                                $count = $r->permissions->count();
                                $coverage = $permissionGroups->flatten()->count() > 0
                                    ? round($count / $permissionGroups->flatten()->count() * 100)
                                    : 0;
                                $isSuper = strcasecmp($r->name, 'Super Admin') === 0;
                            @endphp
                            <tr>
                                <td class="font-medium">
                                    {{ $r->name }}
                                    @if ($isSuper) <span class="badge bg-amber-50 text-amber-700 ml-1 !text-xs">protected</span> @endif
                                </td>
                                <td class="text-xs text-slate-500 font-mono">{{ $r->guard_name }}</td>
                                <td class="text-right tabular-nums">{{ $count }}</td>
                                <td class="w-40">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full bg-inteki-500" style="width:{{ $coverage }}%"></div>
                                        </div>
                                        <span class="text-xs text-slate-600 tabular-nums w-9 text-right">{{ $coverage }}%</span>
                                    </div>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('settings.roles.edit', $r) }}" class="text-sm text-inteki-700 hover:underline">Edit</a>
                                    @unless ($isSuper)
                                        <span class="text-slate-300 mx-1">·</span>
                                        <form method="POST" action="{{ route('settings.roles.destroy', $r) }}" class="inline" onsubmit="return confirm('Delete role {{ $r->name }}? Users assigned to it will lose this role.');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-sm text-red-600 hover:underline">Delete</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-pad">
            <h2 class="text-base font-semibold mb-3">Permission modules</h2>
            <div class="space-y-2 text-sm">
                @foreach ($permissionGroups as $module => $perms)
                    <div class="flex items-center justify-between py-1.5 border-b border-surface-border last:border-0">
                        <span class="font-medium text-slate-700">{{ ucwords(str_replace('_', ' ', $module)) }}</span>
                        <span class="text-xs text-slate-500 tabular-nums">{{ $perms->count() }} actions</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="space-y-4">
        @foreach ($roles as $r)
            <details class="card card-pad">
                <summary class="cursor-pointer flex items-center justify-between">
                    <span class="font-semibold">{{ $r->name }}</span>
                    <span class="text-xs text-slate-500">{{ $r->permissions->count() }} permissions</span>
                </summary>
                <div class="mt-3 flex flex-wrap gap-1">
                    @forelse ($r->permissions->sortBy('name') as $p)
                        <span class="badge bg-slate-100 text-slate-700 font-mono text-[10px]">{{ $p->name }}</span>
                    @empty
                        <span class="text-xs text-slate-500">No permissions assigned.</span>
                    @endforelse
                </div>
            </details>
        @endforeach
    </div>
@endsection
