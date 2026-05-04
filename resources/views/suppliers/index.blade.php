@extends('layouts.app')

@section('title', 'Suppliers')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Suppliers</h1>
            <p class="text-sm text-slate-500">{{ $suppliers->total() }} total · vendors and procurement contacts</p>
        </div>
        @can('supplier.create')
            <a href="{{ route('suppliers.create') }}" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                New supplier
            </a>
        @endcan
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-7">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name, phone, email…" class="input">
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Status</label>
            <select name="status" class="select">
                <option value="">All</option>
                <option value="active"   @selected($filters['status'] === 'active')>Active</option>
                <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('suppliers.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    {{-- Desktop table --}}
    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $s)
                    <tr>
                        <td>
                            <div class="font-medium text-slate-800">{{ $s->name }}</div>
                            @if ($s->address)
                                <div class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($s->address, 60) }}</div>
                            @endif
                        </td>
                        <td class="text-slate-700">{{ $s->phone ?? '—' }}</td>
                        <td class="text-slate-700">{{ $s->email ?? '—' }}</td>
                        <td>
                            @if ($s->is_active)
                                <span class="badge bg-emerald-50 text-emerald-700">Active</span>
                            @else
                                <span class="badge bg-slate-100 text-slate-600">Inactive</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @can('supplier.edit')
                                <a href="{{ route('suppliers.edit', $s) }}" class="text-sm text-inteki-700 hover:underline">Edit</a>
                            @endcan
                            @can('supplier.delete')
                                <span class="text-slate-300 mx-1">·</span>
                                <form method="POST" action="{{ route('suppliers.destroy', $s) }}" class="inline" onsubmit="return confirm('Remove supplier {{ $s->name }}?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm text-red-600 hover:underline">Delete</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-slate-500 text-sm">No suppliers yet. Add your first one.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile cards --}}
    <div class="md:hidden space-y-2">
        @forelse ($suppliers as $s)
            <div class="card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $s->name }}</div>
                    @if ($s->is_active)
                        <span class="badge bg-emerald-50 text-emerald-700">Active</span>
                    @else
                        <span class="badge bg-slate-100 text-slate-600">Inactive</span>
                    @endif
                </div>
                <div class="text-sm text-slate-700">{{ $s->phone ?? '—' }}</div>
                @if ($s->email)
                    <div class="text-xs text-slate-500">{{ $s->email }}</div>
                @endif
                @canany(['supplier.edit','supplier.delete'])
                    <div class="mt-2 flex items-center gap-3 text-sm">
                        @can('supplier.edit')
                            <a href="{{ route('suppliers.edit', $s) }}" class="text-inteki-700 hover:underline">Edit</a>
                        @endcan
                        @can('supplier.delete')
                            <form method="POST" action="{{ route('suppliers.destroy', $s) }}" onsubmit="return confirm('Remove supplier {{ $s->name }}?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline">Delete</button>
                            </form>
                        @endcan
                    </div>
                @endcanany
            </div>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No suppliers yet.</div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $suppliers->links() }}
    </div>
@endsection
