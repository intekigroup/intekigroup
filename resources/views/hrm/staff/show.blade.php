@extends('layouts.app')

@section('title', $staff->full_name)

@php
    $statusBadge = [
        'active'     => 'badge-paid',
        'on_leave'   => 'badge-pending',
        'suspended'  => 'badge bg-amber-100 text-amber-800',
        'resigned'   => 'badge bg-stone-100 text-stone-700',
        'terminated' => 'badge-rejected',
    ];
@endphp

@section('content')
    <div class="flex items-start justify-between gap-3 flex-wrap mb-5">
        <div class="flex items-start gap-3">
            <a href="{{ route('hrm.index') }}" class="ico-btn mt-1" aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $staff->full_name }}</h1>
                <div class="text-sm text-slate-500">
                    <span class="font-mono">{{ $staff->staff_code }}</span>
                    · {{ $staff->position }}
                    · <span class="{{ $statusBadge[$staff->status] ?? 'badge-draft' }}">{{ ucwords(str_replace('_', ' ', $staff->status)) }}</span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('hrm.staff.edit', $staff) }}" class="btn-secondary">Edit</a>
            <form method="POST" action="{{ route('hrm.staff.destroy', $staff) }}" onsubmit="return confirm('Archive {{ $staff->full_name }}?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
        <div class="kpi"><span class="kpi-label">Present this month</span><span class="kpi-value">{{ $stats['present_this_month'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Absent this month</span><span class="kpi-value text-red-700">{{ $stats['absent_this_month'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Pending leaves</span><span class="kpi-value text-amber-700">{{ $stats['leaves_pending'] }}</span></div>
        <div class="kpi"><span class="kpi-label">Outstanding advances</span><span class="kpi-value">TZS {{ number_format($stats['advances_outstanding']) }}</span></div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        <div class="card card-pad xl:col-span-2 space-y-4">
            <h2 class="text-base font-semibold">Profile</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6 text-sm">
                <div><dt class="text-slate-500">Department</dt><dd>{{ $staff->department?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Supervisor</dt><dd>{{ $staff->supervisor?->full_name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Phone</dt><dd>{{ $staff->phone }}</dd></div>
                <div><dt class="text-slate-500">WhatsApp</dt><dd>{{ $staff->whatsapp ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd>{{ $staff->email ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">User account</dt><dd>{{ $staff->user?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Employment</dt><dd>{{ ucwords(str_replace('_', ' ', $staff->employment_type)) }} · {{ ucfirst($staff->work_mode) }}</dd></div>
                <div><dt class="text-slate-500">Joined</dt><dd>{{ $staff->joining_date?->format('M j, Y') }}</dd></div>
                <div><dt class="text-slate-500">Salary</dt><dd class="tabular-nums">TZS {{ number_format($staff->basic_salary) }} · {{ ucfirst($staff->salary_type) }}</dd></div>
                <div><dt class="text-slate-500">Payment</dt><dd>{{ ucwords(str_replace('_', ' ', $staff->payment_method)) }} {{ $staff->bank_account ? '· ' . $staff->bank_account : '' }}</dd></div>
                @if ($staff->emergency_contact_name)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Emergency contact</dt><dd>{{ $staff->emergency_contact_name }} · {{ $staff->emergency_contact_phone }}</dd></div>
                @endif
            </dl>
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                <h2 class="text-base font-semibold mb-3">Brands</h2>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($staff->brands as $b)
                        <span class="badge bg-slate-50 text-slate-700">
                            <span class="w-1.5 h-1.5 rounded-full" style="background-color:{{ $b->color }}"></span>
                            {{ $b->name }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6 mt-6">
        <div class="card card-pad">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-semibold">Recent attendance</h2>
                <a href="{{ route('hrm.attendance.index', ['staff_id' => $staff->id]) }}" class="text-xs text-inteki-700 hover:underline">All</a>
            </div>
            @if ($attendance->count())
                <ul class="divide-y divide-surface-border -mx-2 text-sm">
                    @foreach ($attendance->take(8) as $a)
                        <li class="px-2 py-2 flex items-center justify-between">
                            <div>
                                <div>{{ $a->date?->format('D, M j') }}</div>
                                <div class="text-xs text-slate-500">{{ $a->check_in ?? '—' }} → {{ $a->check_out ?? '—' }}</div>
                            </div>
                            <span class="badge bg-slate-100 text-slate-700">{{ ucwords(str_replace('_', ' ', $a->status)) }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-slate-500">No attendance records this month.</p>
            @endif
        </div>

        <div class="card card-pad">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-semibold">Recent leave requests</h2>
                <a href="{{ route('hrm.leaves.index', ['staff_id' => $staff->id]) }}" class="text-xs text-inteki-700 hover:underline">All</a>
            </div>
            @if ($leaves->count())
                <ul class="divide-y divide-surface-border -mx-2 text-sm">
                    @foreach ($leaves as $l)
                        <li class="px-2 py-2">
                            <div class="flex items-center justify-between">
                                <span class="font-medium">{{ ucfirst($l->leave_type) }} · {{ $l->total_days }}d</span>
                                <span class="badge bg-slate-100 text-slate-700">{{ ucfirst($l->status) }}</span>
                            </div>
                            <div class="text-xs text-slate-500">{{ $l->start_date?->format('M j') }} → {{ $l->end_date?->format('M j') }}</div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-slate-500">No leave requests yet.</p>
            @endif
        </div>

        <div class="card card-pad">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-semibold">Recent advances</h2>
                <a href="{{ route('hrm.advances.index', ['staff_id' => $staff->id]) }}" class="text-xs text-inteki-700 hover:underline">All</a>
            </div>
            @if ($advances->count())
                <ul class="divide-y divide-surface-border -mx-2 text-sm">
                    @foreach ($advances as $adv)
                        <li class="px-2 py-2">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs">{{ $adv->number }}</span>
                                <span class="badge bg-slate-100 text-slate-700">{{ ucfirst($adv->status) }}</span>
                            </div>
                            <div class="flex justify-between text-xs text-slate-500">
                                <span>{{ $adv->created_at?->format('M j') }}</span>
                                <span class="tabular-nums">{{ number_format($adv->amount) }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-slate-500">No advances yet.</p>
            @endif
        </div>
    </div>
@endsection
