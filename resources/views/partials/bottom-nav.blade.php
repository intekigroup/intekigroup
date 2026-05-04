<nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-surface-border h-16 flex items-stretch">
    @php
        // The two work-tabs are role-aware: pick whichever modules the current
        // user has read access to so Designers/Installers/Operators get
        // useful shortcuts instead of always landing on Activities.
        $u = auth()->user();

        $candidates = [
            ['label' => 'Tasks',     'route' => 'tasks.index',        'icon' => 'clipboard', 'permission' => 'task.view'],
            ['label' => 'Activities','route' => 'activities.index',   'icon' => 'clipboard', 'permission' => 'activity.view'],
            ['label' => 'Printing',  'route' => 'printing.index',     'icon' => 'printer',   'permission' => 'printing.view'],
            ['label' => 'InvitePro', 'route' => 'invitepro.index',    'icon' => 'envelope',  'permission' => 'invitepro.view'],
            ['label' => 'Invoices',  'route' => 'invoices.index',     'icon' => 'receipt',   'permission' => 'invoice.view'],
            ['label' => 'Inbox',     'route' => 'inbox.whatsapp',     'icon' => 'envelope',  'permission' => 'communication.view'],
        ];
        $accessible = collect($candidates)->filter(fn ($i) => $u && $u->can($i['permission']))->values();
        $items = [['label' => 'Home', 'route' => 'dashboard', 'icon' => 'home']];
        foreach ($accessible->take(2) as $c) { $items[] = $c; }
        // Fallback: if the user has zero work permissions, still surface Activities to avoid a one-tab nav.
        if (count($items) === 1) { $items[] = ['label' => 'Activities', 'route' => 'activities.index', 'icon' => 'clipboard']; }
    @endphp
    @foreach ($items as $i)
        @php
            $exists = \Illuminate\Support\Facades\Route::has($i['route']);
            $href   = $exists ? route($i['route']) : '#';
            $active = $exists && request()->routeIs($i['route']);
        @endphp
        <a href="{{ $href }}" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-xs {{ $active ? 'text-inteki-700' : 'text-slate-500' }}">
            <x-icon :name="$i['icon']" class="w-5 h-5"/>
            <span>{{ $i['label'] }}</span>
        </a>
    @endforeach

    <button class="flex-1 flex items-center justify-center" data-action="toggle-quick-add" aria-label="Quick add">
        <span class="w-12 h-12 rounded-full bg-inteki-600 text-white grid place-items-center -mt-6 shadow-lg">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
        </span>
    </button>

    @php
        $alertsActive  = request()->routeIs('notifications.index') || request()->routeIs('notifications.read*');
        $profileActive = request()->routeIs('profile.*') || request()->routeIs('notifications.preferences');
    @endphp
    <a href="{{ route('notifications.index') }}" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-xs {{ $alertsActive ? 'text-inteki-700' : 'text-slate-500' }}">
        <x-icon name="bell" class="w-5 h-5"/>
        <span>Alerts</span>
    </a>
    <a href="{{ route('profile.show') }}" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-xs {{ $profileActive ? 'text-inteki-700' : 'text-slate-500' }}">
        <x-icon name="user" class="w-5 h-5"/>
        <span>Profile</span>
    </a>
</nav>
