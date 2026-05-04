@extends('layouts.app')

@section('title', 'Request advance')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('hrm.advances.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <h1 class="text-xl sm:text-2xl">Request advance</h1>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('hrm.advances.store') }}" class="space-y-5 max-w-2xl">
        @csrf

        <div class="card card-pad space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Staff *</label>
                    <select name="staff_id" class="select" required>
                        <option value="">— Select —</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" data-salary="{{ $s->basic_salary }}" @selected(old('staff_id') == $s->id)>
                                {{ $s->full_name }} · TZS {{ number_format($s->basic_salary) }}/mo
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Amount *</label>
                    <input type="number" min="0.01" step="0.01" name="amount" value="{{ old('amount', $advance->amount) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Deduction method *</label>
                    <select name="deduction_method" class="select" required>
                        <option value="once" @selected(old('deduction_method', 'once') === 'once')>One-time</option>
                        <option value="installments" @selected(old('deduction_method') === 'installments')>Installments</option>
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Deduction month *</label>
                    <input type="date" name="deduction_month" value="{{ old('deduction_month', $advance->deduction_month) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Installment amount</label>
                    <input type="number" min="0" step="0.01" name="installment_amount" value="{{ old('installment_amount', 0) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Reason *</label>
                    <textarea name="reason" class="input textarea" rows="3" required>{{ old('reason') }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('hrm.advances.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Submit request</button>
        </div>
    </form>
@endsection
