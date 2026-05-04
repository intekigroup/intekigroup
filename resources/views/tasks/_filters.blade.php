@php $f = $filters; @endphp
<form method="GET" class="card card-pad mb-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
    <input type="hidden" name="view" value="{{ $f['view'] ?? 'list' }}">
    <div class="sm:col-span-4">
        <label class="text-xs text-slate-500">Search</label>
        <input type="search" name="q" value="{{ $f['q'] }}" placeholder="Title or description…" class="input">
    </div>
    <div class="sm:col-span-2">
        <label class="text-xs text-slate-500">Status</label>
        <select name="status" class="select">
            <option value="">Any</option>
            @foreach ($statuses as $k => $v)
                <option value="{{ $k }}" @selected($f['status'] === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </div>
    <div class="sm:col-span-2">
        <label class="text-xs text-slate-500">Priority</label>
        <select name="priority" class="select">
            <option value="">Any</option>
            @foreach ($priorities as $k => $v)
                <option value="{{ $k }}" @selected($f['priority'] === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </div>
    <div class="sm:col-span-2">
        <label class="text-xs text-slate-500">Brand</label>
        <select name="brand_id" class="select">
            <option value="">All</option>
            @foreach ($brands as $b)
                <option value="{{ $b->id }}" @selected($f['brandId'] == $b->id)>{{ $b->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="sm:col-span-2 flex items-end gap-2">
        <button type="submit" class="btn-primary w-full">Filter</button>
        <a href="{{ route('tasks.index', ['view' => $f['view'] ?? 'list']) }}" class="btn-secondary">Clear</a>
    </div>
    <div class="sm:col-span-12">
        <label class="text-xs text-slate-500">Assignee</label>
        <select name="assigned_to_id" class="select">
            <option value="">Anyone</option>
            @foreach ($assignees as $u)
                <option value="{{ $u->id }}" @selected($f['assigneeId'] == $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
    </div>
</form>
