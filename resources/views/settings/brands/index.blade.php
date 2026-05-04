@extends('layouts.app')

@section('title', 'Brand settings')

@section('content')
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">Brands</h1>
            <p class="text-sm text-slate-500">{{ $brands->count() }} brands · click any brand to edit its bank, payment, and document settings.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach ($brands as $b)
            <a href="{{ route('settings.brands.edit', $b) }}" class="card card-pad hover:bg-slate-50 transition {{ $b->is_active ? '' : 'opacity-60' }}">
                <div class="flex items-start justify-between gap-3 mb-2">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full" style="background-color:{{ $b->color }}"></span>
                        <h2 class="text-base font-semibold">{{ $b->name }}</h2>
                    </div>
                    @if ($b->is_active) <span class="badge-paid">Active</span> @else <span class="badge-draft">Inactive</span> @endif
                </div>
                <div class="text-xs text-slate-500 font-mono">{{ $b->code }} · {{ $b->type }}</div>
                <dl class="mt-3 text-sm space-y-1">
                    <div class="flex justify-between"><dt class="text-slate-500">Invoice prefix</dt><dd class="font-mono">{{ $b->invoice_prefix }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Receipt prefix</dt><dd class="font-mono">{{ $b->receipt_prefix }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Bank accounts</dt><dd>{{ count($b->bank_accounts ?? []) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Mobile money</dt><dd>{{ count($b->mobile_money ?? []) }}</dd></div>
                </dl>
            </a>
        @endforeach
    </div>
@endsection
