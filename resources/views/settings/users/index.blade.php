@extends('layouts.app')

@section('title', 'Users')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('settings.index') }}" class="ico-btn" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">Users</h1>
                <p class="text-sm text-slate-500">{{ $users->total() }} accounts · assign roles, brands and login access</p>
            </div>
        </div>
        <a href="{{ route('settings.users.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            New user
        </a>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name, email, phone…" class="input">
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Role</label>
            <select name="role_id" class="select">
                <option value="">Any role</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->id }}" @selected($filters['roleId'] == $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">All</option>
                <option value="active"   @selected($filters['status'] === 'active')>Active</option>
                <option value="disabled" @selected($filters['status'] === 'disabled')>Suspended/invited</option>
                <option value="no_login" @selected($filters['status'] === 'no_login')>Cannot log in</option>
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('settings.users.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email / phone</th>
                    <th>Roles</th>
                    <th>Default brand</th>
                    <th>Status</th>
                    <th>Last login</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td>
                            <div class="font-medium text-slate-800">{{ $u->name }}</div>
                            @if ($u->id === auth()->id())
                                <div class="text-xs text-amber-700">that's you</div>
                            @endif
                        </td>
                        <td class="text-sm text-slate-700">
                            <div>{{ $u->email }}</div>
                            <div class="text-xs text-slate-500">{{ $u->phone ?? '—' }}</div>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                @forelse ($u->roles as $r)
                                    <span class="badge bg-slate-100 text-slate-700">{{ $r->name }}</span>
                                @empty
                                    <span class="text-xs text-slate-400">No roles</span>
                                @endforelse
                            </div>
                        </td>
                        <td>
                            @if ($u->defaultBrand)
                                <span class="badge bg-slate-50 text-slate-700">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $u->defaultBrand->color }}"></span>
                                    {{ $u->defaultBrand->name }}
                                </span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td>
                            @if (! $u->can_login)
                                <span class="badge bg-red-50 text-red-700">No login</span>
                            @elseif ($u->status === 'active')
                                <span class="badge bg-emerald-50 text-emerald-700">Active</span>
                            @else
                                <span class="badge bg-slate-100 text-slate-600">{{ ucfirst($u->status) }}</span>
                            @endif
                        </td>
                        <td class="text-xs text-slate-600 whitespace-nowrap">{{ $u->last_login_at?->diffForHumans() ?? '—' }}</td>
                        <td class="text-right">
                            <a href="{{ route('settings.users.edit', $u) }}" class="text-sm text-inteki-700 hover:underline">Edit</a>
                            @if ($u->id !== auth()->id())
                                <span class="text-slate-300 mx-1">·</span>
                                <form method="POST" action="{{ route('settings.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Delete user {{ $u->name }}? This is permanent.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:underline">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500 text-sm">No users match the filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="md:hidden space-y-2">
        @forelse ($users as $u)
            <a href="{{ route('settings.users.edit', $u) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $u->name }}</div>
                    @if (! $u->can_login)
                        <span class="badge bg-red-50 text-red-700">No login</span>
                    @elseif ($u->status === 'active')
                        <span class="badge bg-emerald-50 text-emerald-700">Active</span>
                    @endif
                </div>
                <div class="text-sm text-slate-700">{{ $u->email }}</div>
                <div class="flex flex-wrap gap-1 mt-1">
                    @foreach ($u->roles as $r)
                        <span class="badge bg-slate-100 text-slate-700 !text-xs">{{ $r->name }}</span>
                    @endforeach
                </div>
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No users match the filters.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
