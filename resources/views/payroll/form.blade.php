@extends('layouts.app')

@section('title', 'New payroll run')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('payroll.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">New payroll run</h1>
            <p class="text-sm text-slate-500">Lines auto-generate from active staff with their basic salary and outstanding advances.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('payroll.store') }}" class="space-y-5 max-w-2xl">
        @csrf

        <div class="card card-pad space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Period (month) *</label>
                    <input type="month" name="period_month" value="{{ old('period_month', $run->period_month ? \Carbon\Carbon::parse($run->period_month)->format('Y-m') : now()->format('Y-m')) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand scope</label>
                    <select name="brand_id" class="select">
                        <option value="">All brands (full payroll)</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $run->brand_id) == $b->id)>{{ $b->name }} only</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Payment date</label>
                    <input type="date" name="payment_date" value="{{ old('payment_date') }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach (['draft','pending_approval'] as $s)
                            <option value="{{ $s }}" @selected(old('status', 'draft') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('payroll.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Create & generate lines</button>
        </div>
    </form>
@endsection
