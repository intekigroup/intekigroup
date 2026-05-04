@extends('layouts.app')

@section('title', $loan->exists ? 'Edit loan · ' . $loan->number : 'Record loan')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('loans.index') }}" class="ico-btn"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg></a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $loan->exists ? 'Edit loan' : 'Record loan' }}</h1>
            <p class="text-sm text-slate-500">{{ $loan->exists ? $loan->number : 'Capture a facility your business has taken from a lender. Schedule is generated on save.' }}</p>
        </div>
    </div>

    @if ($locked ?? false)
        <div class="mb-4 px-4 py-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm">
            This loan already has repayments — fields are read-only. Restructure or write off instead.
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $loan->exists ? route('loans.update', $loan) : route('loans.store') }}"
          class="space-y-5">
        @csrf
        @if ($loan->exists) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Lender</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Lender name *</label>
                    <input type="text" name="lender_name" value="{{ old('lender_name', $loan->lender_name) }}" class="input" required @disabled($locked ?? false) placeholder="e.g. NMB Bank, CRDB, Equity">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Linked supplier <span class="text-slate-400">(optional)</span></label>
                    <select name="lender_supplier_id" class="select" @disabled($locked ?? false)>
                        <option value="">— None —</option>
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}" @selected(old('lender_supplier_id', $loan->lender_supplier_id) == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand <span class="text-slate-400">(borrower)</span></label>
                    <select name="brand_id" class="select" @disabled($locked ?? false)>
                        <option value="">— Group level —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $loan->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Purpose</label>
                    <input type="text" name="purpose" value="{{ old('purpose', $loan->purpose) }}" class="input" @disabled($locked ?? false) placeholder="e.g. Working capital, Vehicle, Equipment">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Terms</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Principal *</label>
                    <input type="number" min="0.01" step="0.01" name="principal" value="{{ old('principal', $loan->principal) }}" class="input font-mono" required @disabled($locked ?? false)>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Currency *</label>
                    <input type="text" name="currency" value="{{ old('currency', $loan->currency ?: 'TZS') }}" class="input font-mono" maxlength="8" required @disabled($locked ?? false)>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Interest method *</label>
                    <select name="interest_method" class="select" required @disabled($locked ?? false)>
                        @foreach ($methods as $k => $v)
                            <option value="{{ $k }}" @selected(old('interest_method', $loan->interest_method ?: 'reducing') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Annual interest rate (%) *</label>
                    <input type="number" min="0" max="100" step="0.0001" name="interest_rate" value="{{ old('interest_rate', $loan->interest_rate ?: 0) }}" class="input font-mono" required @disabled($locked ?? false)>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Tenor (months) *</label>
                    <input type="number" min="1" max="360" step="1" name="tenor_months" value="{{ old('tenor_months', $loan->tenor_months ?: 12) }}" class="input font-mono" required @disabled($locked ?? false)>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Disbursement date *</label>
                    <input type="date" name="start_date" value="{{ old('start_date', optional($loan->start_date)->toDateString()) }}" class="input" required @disabled($locked ?? false)>
                </div>
                <div>
                    <label class="text-sm text-slate-600">First repayment date *</label>
                    <input type="date" name="first_repayment_date" value="{{ old('first_repayment_date', optional($loan->first_repayment_date)->toDateString()) }}" class="input" required @disabled($locked ?? false)>
                </div>
            </div>
            <div>
                <label class="text-sm text-slate-600">Notes</label>
                <textarea name="notes" rows="3" class="input textarea" @disabled($locked ?? false)>{{ old('notes', $loan->notes) }}</textarea>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('loans.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary" @disabled($locked ?? false)>{{ $loan->exists ? 'Save & regenerate schedule' : 'Record loan' }}</button>
        </div>
    </form>
@endsection
