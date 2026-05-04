@php
    // Each item lists the permission(s) needed to see it. Empty 'permission' = always visible to authed users.
    $nav = [
        ['label' => 'Dashboard',    'route' => 'dashboard',                'icon' => 'home',     'permission' => null],
        ['label' => 'CRM',          'route' => 'clients.index',            'icon' => 'users',    'permission' => 'client.view'],
        ['label' => 'Leads',        'route' => 'leads.index',              'icon' => 'spark',    'permission' => 'lead.view'],
        ['label' => 'Quotations',   'route' => 'quotations.index',         'icon' => 'doc',      'permission' => 'quotation.view'],
        ['label' => 'Invoices',     'route' => 'invoices.index',           'icon' => 'receipt',  'permission' => 'invoice.view'],
        ['label' => 'Payments',     'route' => 'payments.index',           'icon' => 'cash',     'permission' => 'payment.view'],
        ['label' => 'Reconcile',    'route' => 'reconciliation.index',     'icon' => 'cash',     'permission' => 'payment.reconcile'],
        ['label' => 'Expenses',     'route' => 'expenses.index',           'icon' => 'wallet',   'permission' => 'expense.view'],
        ['label' => 'Recurring',    'route' => 'recurring-expenses.index', 'icon' => 'repeat',   'permission' => 'expense.recurring'],
        ['label' => 'Suppliers',    'route' => 'suppliers.index',          'icon' => 'users',    'permission' => 'supplier.view'],
        ['label' => 'Loans',        'route' => 'loans.index',              'icon' => 'banknote', 'permission' => 'loan.view'],
        ['label' => 'Projects',     'route' => 'projects.index',           'icon' => 'kanban',   'permission' => 'project.view'],
        ['label' => 'Printing',     'route' => 'printing.index',           'icon' => 'printer',  'permission' => 'printing.view'],
        ['label' => 'Stock',        'route' => 'stock.index',              'icon' => 'printer',  'permission' => 'stock.view'],
        ['label' => 'InvitePro',    'route' => 'invitepro.index',          'icon' => 'envelope', 'permission' => 'invitepro.view'],
        ['label' => 'Subscriptions','route' => 'subscriptions.index',      'icon' => 'repeat',   'permission' => 'subscription.view'],
        ['label' => 'Timeless',     'route' => 'timeless.index',           'icon' => 'video',    'permission' => 'video_project.view'],
        ['label' => 'HRM',          'route' => 'hrm.index',                'icon' => 'badge',    'permission' => 'staff.view'],
        ['label' => 'Payroll',      'route' => 'payroll.index',            'icon' => 'banknote', 'permission' => 'payroll.view'],
        ['label' => 'Tasks',        'route' => 'tasks.index',              'icon' => 'clipboard','permission' => 'task.view'],
        ['label' => 'Activities',   'route' => 'activities.index',         'icon' => 'clipboard','permission' => 'activity.view'],
        ['label' => 'Comms',        'route' => 'communications.index',     'icon' => 'envelope', 'permission' => 'communication.view'],
        ['label' => 'WA Inbox',     'route' => 'inbox.whatsapp',           'icon' => 'envelope', 'permission' => 'communication.view'],
        ['label' => 'Automation',   'route' => 'automation.index',         'icon' => 'bolt',     'permission' => 'automation.view'],
        ['label' => 'Approvals',    'route' => 'approvals.index',          'icon' => 'clipboard','permission' => 'expense.view'],
        ['label' => 'Reports',      'route' => 'reports.index',            'icon' => 'chart',    'permission' => 'report.view'],
        ['label' => 'Audit log',    'route' => 'audit.index',              'icon' => 'doc',      'permission' => 'audit.view'],
        ['label' => 'Settings',     'route' => 'settings.index',           'icon' => 'cog',      'permission' => 'setting.configure'],
    ];

    $user = auth()->user();
    $nav = array_values(array_filter($nav, function ($item) use ($user) {
        if (! $user) return false;
        if (! \Illuminate\Support\Facades\Route::has($item['route'])) return false;
        return $item['permission'] === null || $user->can($item['permission']);
    }));
@endphp

<aside id="sidebar"
       class="fixed lg:sticky top-0 left-0 z-40 h-screen w-64 bg-white border-r border-surface-border
              transform -translate-x-full lg:translate-x-0 transition-transform duration-200 flex flex-col">
    <div class="h-16 px-4 flex items-center justify-between border-b border-surface-border">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-lg bg-inteki-600 text-white grid place-items-center font-bold">i</span>
            <span class="font-semibold text-slate-900">Inteki OS</span>
        </a>
        <button class="lg:hidden ico-btn" data-action="close-sidebar" aria-label="Close menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto p-3 space-y-0.5">
        @foreach ($nav as $item)
            @php
                $href   = route($item['route']);
                $active = request()->routeIs($item['route']);
            @endphp
            <a href="{{ $href }}" class="sidebar-link {{ $active ? 'active' : '' }}">
                <x-icon :name="$item['icon']" class="w-5 h-5 shrink-0" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="p-3 border-t border-surface-border">
        <div class="flex items-center gap-2 text-xs text-slate-500">
            <span id="net-status" class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span>Inteki Central OS · v1.0</span>
        </div>
    </div>
</aside>
