@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $firstName = explode(' ', trim((string) auth()->user()?->name))[0] ?? 'there';
    @endphp
    <div class="flex items-end justify-between flex-wrap gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $greeting }}, {{ $firstName }}</h1>
            <p class="text-sm text-slate-500">
                @if ($activeBrand)
                    Pinned to <span class="badge bg-slate-50 text-slate-700"><span class="w-1.5 h-1.5 rounded-full inline-block" style="background-color:{{ $activeBrand->color }}"></span> {{ $activeBrand->name }}</span> ·
                    use the brand selector in the top-right to clear or switch.
                @elseif ($isSuper)
                    Showing <strong>{{ $scopeLabel }}</strong> — switch to a single brand from the selector in the top-right for a focused view.
                @else
                    Your dashboard scope: <strong>{{ $scopeLabel }}</strong>.
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard.customize') }}" class="btn-secondary" title="Customize widgets">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h12M3 18h6"/></svg>
                Customize
            </a>
            @can('invoice.create')
                <a href="{{ route('invoices.create') }}" class="btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    New invoice
                </a>
            @endcan
        </div>
    </div>

    @php $hidden = $hiddenWidgets ?? []; @endphp

    {{-- KPI grid --}}
    @unless (in_array('kpis', $hidden, true))
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4 mb-6">
        @foreach ($kpis as $k)
            <div class="kpi">
                <span class="kpi-label">{{ $k['label'] }}</span>
                <span class="kpi-value">{{ $k['value'] }}</span>
                <span class="text-xs {{ ($k['trend'] ?? 0) >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                    {{ ($k['trend'] ?? 0) >= 0 ? '▲' : '▼' }} {{ $k['hint'] ?? '' }}
                </span>
            </div>
        @endforeach
    </div>
    @endunless

    @if (! in_array('brand_performance', $hidden, true) || ! in_array('approvals_list', $hidden, true))
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
        {{-- Brand performance --}}
        @unless (in_array('brand_performance', $hidden, true))
        <div class="card card-pad xl:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold">{{ $activeBrand ? $activeBrand->name . ' · revenue' : 'Brand performance' }}</h2>
                <a href="{{ route('reports.sales') }}" class="text-sm text-inteki-700 hover:underline">View report</a>
            </div>
            <div class="space-y-3">
                @foreach ($brandPerformance as $bp)
                    <div>
                        <div class="flex items-center justify-between text-sm mb-1.5">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full" style="{{ $bp['style'] ?? '' }}"></span>
                                <span class="font-medium text-slate-800">{{ $bp['name'] }}</span>
                            </div>
                            <div class="text-slate-500 tabular-nums">TZS {{ number_format($bp['revenue']) }}</div>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full" style="{{ $bp['style'] ?? '' }}; width: {{ $bp['percent'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endunless

        {{-- Pending approvals --}}
        @unless (in_array('approvals_list', $hidden, true))
        <div class="card card-pad">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold">Pending approvals</h2>
                <span class="badge-pending">{{ count($approvals) }}</span>
            </div>
            <ul class="divide-y divide-surface-border -mx-2">
                @foreach ($approvals as $a)
                    <li class="px-2 py-3 flex items-start gap-3">
                        <span class="w-9 h-9 rounded-lg bg-inteki-50 text-inteki-700 grid place-items-center shrink-0">
                            <x-icon :name="$a['icon']" class="w-4 h-4"/>
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-medium text-slate-800 truncate">{{ $a['title'] }}</div>
                            <div class="text-xs text-slate-500">{{ $a['meta'] }}</div>
                        </div>
                        <button class="btn-secondary !h-8 !px-2 text-xs">Review</button>
                    </li>
                @endforeach
            </ul>
        </div>
        @endunless
    </div>
    @endif

    {{-- Prior-month digest widget (leadership only) --}}
    @if (! empty($digest) && ! in_array('digest', $hidden, true))
        @php $p = $digest['pnl']['totals']; $net = $digest['pnl']['net_total']; @endphp
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6 mt-6">
            <div class="card card-pad">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-base font-semibold">{{ $digest['month_label'] }} P&L</h2>
                    <a href="{{ route('reports.pnl', ['from' => $digest['from'], 'to' => $digest['to']]) }}" class="text-xs text-inteki-700 hover:underline">Open</a>
                </div>
                <dl class="text-sm space-y-1">
                    <div class="flex justify-between"><dt class="text-slate-500">Revenue</dt><dd class="text-emerald-700 tabular-nums">{{ number_format($p['revenue']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Expenses</dt><dd class="text-amber-700 tabular-nums">({{ number_format($p['expenses']) }})</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Payroll</dt><dd class="text-violet-700 tabular-nums">({{ number_format($p['payroll']) }})</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Loan interest</dt><dd class="text-red-700 tabular-nums">({{ number_format($p['loan_interest']) }})</dd></div>
                    <div class="flex justify-between pt-2 mt-1 border-t border-surface-border font-semibold">
                        <dt>Net profit</dt>
                        <dd class="tabular-nums {{ $net >= 0 ? 'text-emerald-700' : 'text-red-700' }}">TZS {{ number_format($net) }}</dd>
                    </div>
                </dl>
                <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="rounded bg-slate-50 py-2"><div class="text-slate-500">Invoices</div><div class="font-semibold">{{ $digest['kpis']['invoices_issued'] }}</div></div>
                    <div class="rounded bg-slate-50 py-2"><div class="text-slate-500">Payments</div><div class="font-semibold">{{ $digest['kpis']['payments_received'] }}</div></div>
                    <div class="rounded bg-slate-50 py-2"><div class="text-slate-500">Cash in</div><div class="font-semibold">{{ number_format($digest['kpis']['cash_in']) }}</div></div>
                </div>
            </div>

            <div class="card card-pad">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-base font-semibold">{{ $digest['month_label'] }} top clients</h2>
                </div>
                @if (empty($digest['top_clients']))
                    <p class="text-sm text-slate-500">No invoiced clients in {{ $digest['month_label'] }}.</p>
                @else
                    <ul class="divide-y divide-surface-border -mx-2">
                        @foreach ($digest['top_clients'] as $c)
                            <li class="px-2 py-2 flex items-center justify-between text-sm">
                                <div>
                                    <div class="font-medium text-slate-800">{{ $c['client'] }}</div>
                                    <div class="text-xs text-slate-500">{{ $c['count'] }} invoice{{ $c['count'] === 1 ? '' : 's' }}</div>
                                </div>
                                <div class="font-semibold tabular-nums">{{ number_format($c['revenue']) }}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="card card-pad">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-base font-semibold">Overdue AR (now)</h2>
                    <span class="text-xs text-slate-500">{{ $digest['kpis']['overdue_count'] }} · TZS {{ number_format($digest['kpis']['overdue_amount']) }}</span>
                </div>
                @if (empty($digest['overdue_ar']))
                    <p class="text-sm text-slate-500">No overdue invoices.</p>
                @else
                    <ul class="divide-y divide-surface-border -mx-2">
                        @foreach (array_slice($digest['overdue_ar'], 0, 5) as $r)
                            <li class="px-2 py-2 flex items-center justify-between text-sm">
                                <div>
                                    <div class="font-mono text-xs text-slate-700">{{ $r['number'] }}</div>
                                    <div class="text-xs text-slate-500">{{ $r['client'] }} · due {{ $r['due'] }}</div>
                                </div>
                                <div class="font-semibold tabular-nums text-amber-700">{{ number_format($r['balance']) }}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if (count($digest['overdue_ar']) > 5)
                    <a href="{{ route('reports.ar') }}" class="text-xs text-inteki-700 hover:underline mt-2 inline-block">+{{ count($digest['overdue_ar']) - 5 }} more · view AR aging</a>
                @endif
            </div>
        </div>
    @endif

    {{-- Recent invoices + activity --}}
    @if (! in_array('recent_invoices', $hidden, true) || ! in_array('activity', $hidden, true))
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6 mt-6">
        @unless (in_array('recent_invoices', $hidden, true))
        <div class="card card-pad xl:col-span-2 overflow-hidden">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold">Recent invoices</h2>
                <a href="{{ route('invoices.index') }}" class="text-sm text-inteki-700 hover:underline">All invoices</a>
            </div>

            {{-- Desktop table --}}
            <div class="hidden md:block table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Invoice</th><th>Brand</th><th>Client</th><th class="text-right">Total</th><th class="text-right">Balance</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentInvoices as $inv)
                            <tr>
                                <td class="font-medium text-slate-800">{{ $inv['number'] }}</td>
                                <td>
                                    <span class="badge bg-slate-100 text-slate-700">
                                        <span class="w-1.5 h-1.5 rounded-full" style="{{ $inv['brand_color'] }}"></span>
                                        {{ $inv['brand'] }}
                                    </span>
                                </td>
                                <td class="text-slate-700">{{ $inv['client'] }}</td>
                                <td class="text-right tabular-nums">{{ number_format($inv['total']) }}</td>
                                <td class="text-right tabular-nums">{{ number_format($inv['balance']) }}</td>
                                <td>{!! $inv['status_html'] !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards --}}
            <div class="md:hidden space-y-2">
                @foreach ($recentInvoices as $inv)
                    <div class="border border-surface-border rounded-xl p-3">
                        <div class="flex items-start justify-between gap-2 mb-1.5">
                            <div class="font-medium text-sm text-slate-800">{{ $inv['number'] }}</div>
                            {!! $inv['status_html'] !!}
                        </div>
                        <div class="text-sm text-slate-700">{{ $inv['client'] }}</div>
                        <div class="text-xs text-slate-500 mb-2">{{ $inv['brand'] }}</div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">Balance</span>
                            <span class="tabular-nums font-medium">TZS {{ number_format($inv['balance']) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endunless

        @unless (in_array('activity', $hidden, true))
        <div class="card card-pad">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold">Today’s activity</h2>
                @can('audit.view')<a href="{{ route('audit.index') }}" class="text-sm text-inteki-700 hover:underline">All</a>@endcan
            </div>
            <ol class="space-y-4 relative">
                @foreach ($activity as $a)
                    <li class="flex gap-3">
                        <span class="w-2 h-2 rounded-full mt-2 {{ $a['dot'] }}"></span>
                        <div class="flex-1">
                            <div class="text-sm text-slate-800">{{ $a['text'] }}</div>
                            <div class="text-xs text-slate-500">{{ $a['time'] }}</div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
        @endunless
    </div>
    @endif
@endsection
