@extends('layouts.app')

@section('title', $run->number)

@php
    $statusBadge = [
        'draft'            => 'badge-draft',
        'pending_approval' => 'badge-pending',
        'approved'         => 'badge-approved',
        'partial'          => 'badge-partial',
        'paid'             => 'badge-paid',
        'rejected'         => 'badge bg-red-100 text-red-700',
        'locked'           => 'badge bg-stone-100 text-stone-700',
        'cancelled'        => 'badge-rejected',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('payroll.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $run->period_month?->format('F Y') }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="font-mono">{{ $run->number }}</span>
                    · <span class="{{ $statusBadge[$run->status] ?? 'badge-draft' }}">{{ $statuses[$run->status] ?? $run->status }}</span>
                    @if ($run->is_locked) · <span class="text-xs">🔒 locked</span> @endif
                    · {{ $run->brand?->name ?? 'All brands' }}
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @if (in_array($run->status, ['draft','pending_approval']))
                <form method="POST" action="{{ route('payroll.approve', $run) }}">
                    @csrf
                    <button type="submit" class="btn-primary">Approve run</button>
                </form>
            @endif
            @if (in_array($run->status, ['approved','partial']))
                <form method="POST" action="{{ route('payroll.payAll', $run) }}" onsubmit="return confirm('Pay all {{ $run->lines->count() }} staff and lock this payroll run?');">
                    @csrf
                    <button type="submit" class="btn-primary">Pay all & lock</button>
                </form>
            @endif
            @if (! $run->is_locked && $run->status !== 'paid')
                <form method="POST" action="{{ route('payroll.destroy', $run) }}" onsubmit="return confirm('Delete this draft payroll run? Lines will be discarded.');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-danger">Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Lines</span><span class="kpi-value">{{ $run->lines->count() }}</span></div>
        <div class="kpi"><span class="kpi-label">Gross</span><span class="kpi-value">TZS {{ number_format($run->gross_total) }}</span></div>
        <div class="kpi"><span class="kpi-label">Deductions</span><span class="kpi-value text-amber-700">TZS {{ number_format($run->deduction_total) }}</span></div>
        <div class="kpi"><span class="kpi-label">Net payable</span><span class="kpi-value text-emerald-700">TZS {{ number_format($run->net_total) }}</span></div>
    </div>

    <div class="card overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Staff</th>
                    <th class="text-right">Basic</th>
                    <th class="text-right">Allow.</th>
                    <th class="text-right">OT</th>
                    <th class="text-right">Comm.</th>
                    <th class="text-right">Bonus</th>
                    <th class="text-right">Advance</th>
                    <th class="text-right">Absence</th>
                    <th class="text-right">Other</th>
                    <th class="text-right">Gross</th>
                    <th class="text-right">Net</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($run->lines as $line)
                    <tr>
                        <form method="POST" action="{{ route('payroll.lines.update', $line) }}" id="line-{{ $line->id }}">
                            @csrf @method('PUT')
                        </form>
                        <td>
                            <div class="font-medium">{{ $line->staff?->full_name }}</div>
                            <div class="text-xs text-slate-500 font-mono">{{ $line->staff?->staff_code }}</div>
                        </td>
                        <td class="text-right tabular-nums">{{ number_format($line->basic_salary) }}</td>
                        <td><input form="line-{{ $line->id }}" type="number" min="0" step="0.01" name="allowances" value="{{ $line->allowances }}" class="input !h-9 !px-2 text-right tabular-nums w-24" {{ $run->is_locked ? 'disabled' : '' }}></td>
                        <td><input form="line-{{ $line->id }}" type="number" min="0" step="0.01" name="overtime" value="{{ $line->overtime }}" class="input !h-9 !px-2 text-right tabular-nums w-24" {{ $run->is_locked ? 'disabled' : '' }}></td>
                        <td><input form="line-{{ $line->id }}" type="number" min="0" step="0.01" name="commission" value="{{ $line->commission }}" class="input !h-9 !px-2 text-right tabular-nums w-24" {{ $run->is_locked ? 'disabled' : '' }}></td>
                        <td><input form="line-{{ $line->id }}" type="number" min="0" step="0.01" name="bonus" value="{{ $line->bonus }}" class="input !h-9 !px-2 text-right tabular-nums w-24" {{ $run->is_locked ? 'disabled' : '' }}></td>
                        <td class="text-right tabular-nums text-amber-700">{{ number_format($line->advance_deduction) }}</td>
                        <td><input form="line-{{ $line->id }}" type="number" min="0" step="0.01" name="absence_deduction" value="{{ $line->absence_deduction }}" class="input !h-9 !px-2 text-right tabular-nums w-24" {{ $run->is_locked ? 'disabled' : '' }}></td>
                        <td><input form="line-{{ $line->id }}" type="number" min="0" step="0.01" name="other_deduction" value="{{ $line->other_deduction }}" class="input !h-9 !px-2 text-right tabular-nums w-24" {{ $run->is_locked ? 'disabled' : '' }}></td>
                        <td class="text-right tabular-nums font-medium">{{ number_format($line->gross_pay) }}</td>
                        <td class="text-right tabular-nums font-semibold {{ $line->net_pay < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format($line->net_pay) }}</td>
                        <td>
                            @if ($line->status === 'paid')
                                <span class="badge-paid">Paid</span>
                            @elseif ($line->status === 'approved')
                                <span class="badge-approved">Approved</span>
                            @else
                                <span class="badge-draft">Draft</span>
                            @endif
                        </td>
                        <td>
                            @if (! $run->is_locked)
                                <button form="line-{{ $line->id }}" type="submit" class="text-xs text-inteki-700 hover:underline">Save</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
                @if ($run->lines->isEmpty())
                    <tr><td colspan="13" class="px-4 py-10 text-center text-slate-500 text-sm">No lines.</td></tr>
                @endif
            </tbody>
        </table>
    </div>

    <div class="mt-4 text-xs text-slate-500">
        Prepared by {{ $run->preparedBy?->name ?? '—' }}
        @if ($run->approvedBy) · approved by {{ $run->approvedBy->name }} @endif
        @if ($run->payment_date) · paid {{ $run->payment_date->format('M j, Y') }} @endif
    </div>
@endsection
