@php
    $reportNav = [
        ['route' => 'reports.index',      'label' => 'Overview'],
        ['route' => 'reports.sales',      'label' => 'Sales'],
        ['route' => 'reports.ar',         'label' => 'AR aging'],
        ['route' => 'reports.expenses',   'label' => 'Expenses'],
        ['route' => 'reports.payroll',    'label' => 'Payroll'],
        ['route' => 'reports.activities',      'label' => 'Activities'],
        ['route' => 'reports.activitiesDaily', 'label' => 'Daily activities'],
        ['route' => 'reports.cashflow',        'label' => 'Cashflow'],
        ['route' => 'reports.productivity',    'label' => 'Productivity'],
        ['route' => 'reports.pnl',             'label' => 'P&L'],
        ['route' => 'reports.vat',             'label' => 'VAT'],
    ];
@endphp

<div class="flex items-center gap-1 sm:gap-2 mb-5 overflow-x-auto -mx-1 px-1">
    @foreach ($reportNav as $item)
        @php $active = request()->routeIs($item['route']); @endphp
        <a href="{{ route($item['route']) }}"
           class="px-3 py-1.5 rounded-lg text-sm whitespace-nowrap {{ $active ? 'bg-inteki-50 text-inteki-700 font-medium' : 'text-slate-600 hover:bg-slate-100' }}">
            {{ $item['label'] }}
        </a>
    @endforeach
</div>
