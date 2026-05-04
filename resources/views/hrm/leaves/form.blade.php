@extends('layouts.app')

@section('title', 'New leave request')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('hrm.leaves.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <h1 class="text-xl sm:text-2xl">New leave request</h1>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('hrm.leaves.store') }}" class="space-y-5 max-w-2xl">
        @csrf

        <div class="card card-pad space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Staff *</label>
                    <select name="staff_id" class="select" required>
                        <option value="">— Select —</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" @selected(old('staff_id') == $s->id)>{{ $s->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Type *</label>
                    <select name="leave_type" class="select" required>
                        @foreach (['annual','sick','emergency','maternity','unpaid','study','off'] as $t)
                            <option value="{{ $t }}" @selected(old('leave_type', 'annual') === $t)>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Hand-over staff</label>
                    <select name="handover_staff_id" class="select">
                        <option value="">—</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" @selected(old('handover_staff_id') == $s->id)>{{ $s->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Start date *</label>
                    <input type="date" name="start_date" value="{{ old('start_date', $leave->start_date) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">End date *</label>
                    <input type="date" name="end_date" value="{{ old('end_date', $leave->end_date) }}" class="input" required>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Reason *</label>
                    <textarea name="reason" class="input textarea" rows="3" required>{{ old('reason') }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('hrm.leaves.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Submit request</button>
        </div>
    </form>
@endsection
