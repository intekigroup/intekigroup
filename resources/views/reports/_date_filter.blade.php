@props(['from', 'to'])

<form method="GET" class="card card-pad mb-5 grid grid-cols-1 sm:grid-cols-12 gap-3">
    <div class="sm:col-span-4">
        <label class="text-xs text-slate-500">From</label>
        <input type="date" name="from" value="{{ $from }}" class="input">
    </div>
    <div class="sm:col-span-4">
        <label class="text-xs text-slate-500">To</label>
        <input type="date" name="to" value="{{ $to }}" class="input">
    </div>
    <div class="sm:col-span-4 flex items-end gap-2">
        <button type="submit" class="btn-primary w-full">Apply</button>
        <a href="{{ url()->current() }}" class="btn-secondary">Reset</a>
    </div>
</form>
