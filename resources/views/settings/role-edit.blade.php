@extends('layouts.app')

@section('title', 'Edit role · ' . $role->name)

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.roles') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="flex-1">
            <h1 class="text-xl sm:text-2xl">{{ $role->name }}</h1>
            <p class="text-sm text-slate-500">
                {{ count($assignedIds) }} of {{ $permissionGroups->flatten()->count() }} permissions assigned
                @if ($isProtected) · <span class="text-amber-700">protected role — name & permissions are locked</span> @endif
            </p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.roles.update', $role) }}" id="role-form" class="space-y-5">
        @csrf @method('PUT')

        <div class="card card-pad space-y-3">
            <h2 class="text-base font-semibold">Identity</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="text-sm text-slate-600">Role name *</label>
                    <input type="text" name="name" value="{{ old('name', $role->name) }}" class="input" required @disabled($isProtected)>
                </div>
                <div class="flex items-end">
                    <div class="text-xs text-slate-500">Guard: <span class="font-mono">{{ $role->guard_name }}</span></div>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-2">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <h2 class="text-base font-semibold">Permissions</h2>
                <div class="flex items-center gap-2 text-sm">
                    <button type="button" class="btn-secondary !h-8" data-action="check-all" @disabled($isProtected)>Check all</button>
                    <button type="button" class="btn-secondary !h-8" data-action="uncheck-all" @disabled($isProtected)>Uncheck all</button>
                    <input type="search" id="perm-filter" class="input !h-8 w-44" placeholder="Filter…">
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach ($permissionGroups as $module => $perms)
                    @php
                        $moduleAssigned = $perms->whereIn('id', $assignedIds)->count();
                        $moduleTotal    = $perms->count();
                    @endphp
                    <div class="rounded-lg border border-surface-border p-3 perm-group" data-module="{{ $module }}">
                        <div class="flex items-center justify-between mb-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" class="module-toggle"
                                       data-module="{{ $module }}"
                                       @checked($moduleAssigned === $moduleTotal && $moduleTotal > 0)
                                       @disabled($isProtected)>
                                <span class="font-medium text-slate-800">{{ ucwords(str_replace('_', ' ', $module)) }}</span>
                            </label>
                            <span class="text-xs text-slate-500"><span class="module-count">{{ $moduleAssigned }}</span>/{{ $moduleTotal }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach ($perms as $p)
                                <label class="flex items-center gap-1.5 text-xs perm-row" data-name="{{ $p->name }}">
                                    <input type="checkbox" name="permission_ids[]" value="{{ $p->id }}"
                                           class="perm-cb" data-module="{{ $module }}"
                                           @checked(in_array($p->id, $assignedIds))
                                           @disabled($isProtected)>
                                    <span class="text-slate-700 font-mono">{{ str_replace($module . '.', '', $p->name) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('settings.roles') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary" @disabled($isProtected)>Save permissions</button>
        </div>
    </form>

    <script>
        (function () {
            const form = document.getElementById('role-form');

            function refreshModuleCounts() {
                form.querySelectorAll('.perm-group').forEach((group) => {
                    const cbs   = group.querySelectorAll('.perm-cb');
                    const total = cbs.length;
                    const on    = Array.from(cbs).filter(c => c.checked).length;
                    group.querySelector('.module-count').textContent = on;
                    const toggle = group.querySelector('.module-toggle');
                    toggle.checked       = on === total && total > 0;
                    toggle.indeterminate = on > 0 && on < total;
                });
            }

            form.addEventListener('change', (e) => {
                if (e.target.classList.contains('module-toggle')) {
                    const want = e.target.checked;
                    const mod  = e.target.dataset.module;
                    form.querySelectorAll(`.perm-cb[data-module="${mod}"]`).forEach(c => c.checked = want);
                }
                refreshModuleCounts();
            });

            form.querySelectorAll('[data-action="check-all"]').forEach(b => b.addEventListener('click', () => {
                form.querySelectorAll('.perm-cb').forEach(c => c.checked = true);
                refreshModuleCounts();
            }));
            form.querySelectorAll('[data-action="uncheck-all"]').forEach(b => b.addEventListener('click', () => {
                form.querySelectorAll('.perm-cb').forEach(c => c.checked = false);
                refreshModuleCounts();
            }));

            const filter = document.getElementById('perm-filter');
            filter.addEventListener('input', () => {
                const q = filter.value.trim().toLowerCase();
                form.querySelectorAll('.perm-group').forEach((group) => {
                    let visible = 0;
                    group.querySelectorAll('.perm-row').forEach((row) => {
                        const match = !q || row.dataset.name.toLowerCase().includes(q);
                        row.style.display = match ? '' : 'none';
                        if (match) visible++;
                    });
                    group.style.display = visible ? '' : 'none';
                });
            });

            refreshModuleCounts();
        })();
    </script>
@endsection
