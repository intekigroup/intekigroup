@extends('layouts.app')

@section('title', 'Clients')

@section('content')
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">Clients</h1>
            <p class="text-sm text-slate-500">{{ $clients->total() }} total · CRM directory across all brands</p>
        </div>
        <a href="{{ route('clients.create') }}" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            New client
        </a>
    </div>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="sm:col-span-5">
            <label class="text-xs text-slate-500">Search</label>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name, phone, email, code…" class="input">
        </div>
        <div class="sm:col-span-3">
            <label class="text-xs text-slate-500">Brand</label>
            <select name="brand_id" class="select">
                <option value="">All brands</option>
                @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected($filters['brandId'] == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="text-xs text-slate-500">Type</label>
            <select name="type" class="select">
                <option value="">Any</option>
                @foreach (['individual','company','ngo','school','hospital','lodge','government','event'] as $t)
                    <option value="{{ $t }}" @selected($filters['type'] === $t)>{{ ucfirst($t) }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2 flex items-end gap-2">
            <button type="submit" class="btn-primary w-full">Filter</button>
            <a href="{{ route('clients.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    {{-- Desktop table --}}
    <div class="hidden md:block table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Phone</th>
                    <th>Region</th>
                    <th>Brands</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($clients as $c)
                    <tr>
                        <td class="font-mono text-xs text-slate-600">{{ $c->client_code }}</td>
                        <td>
                            <div class="font-medium text-slate-800">{{ $c->name }}</div>
                            @if ($c->company_name && $c->company_name !== $c->name)
                                <div class="text-xs text-slate-500">{{ $c->company_name }}</div>
                            @endif
                        </td>
                        <td><span class="badge bg-slate-100 text-slate-700">{{ ucfirst($c->client_type) }}</span></td>
                        <td class="text-slate-700">{{ $c->phone }}</td>
                        <td class="text-slate-700">{{ $c->region ?? '—' }}</td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                @foreach ($c->brands as $b)
                                    <span class="badge bg-slate-50 text-slate-700">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $b->color }}"></span>
                                        {{ $b->name }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('clients.show', $c) }}" class="text-sm text-inteki-700 hover:underline">View</a>
                            <span class="text-slate-300 mx-1">·</span>
                            <a href="{{ route('clients.edit', $c) }}" class="text-sm text-inteki-700 hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500 text-sm">No clients yet. Create your first one.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile cards --}}
    <div class="md:hidden space-y-2">
        @forelse ($clients as $c)
            <a href="{{ route('clients.show', $c) }}" class="block card card-pad">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="font-medium text-slate-800">{{ $c->name }}</div>
                    <span class="badge bg-slate-100 text-slate-700">{{ ucfirst($c->client_type) }}</span>
                </div>
                <div class="text-sm text-slate-700">{{ $c->phone }}</div>
                <div class="text-xs text-slate-500 mt-1">{{ $c->client_code }} · {{ $c->region ?? '—' }}</div>
                @if ($c->brands->count())
                    <div class="flex flex-wrap gap-1 mt-2">
                        @foreach ($c->brands as $b)
                            <span class="badge bg-slate-50 text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $b->color }}"></span>
                                {{ $b->name }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </a>
        @empty
            <div class="card card-pad text-center text-slate-500 text-sm">No clients yet.</div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $clients->links() }}
    </div>
@endsection
