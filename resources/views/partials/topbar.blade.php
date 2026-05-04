@php
    $allowed   = \App\Scopes\BrandScope::userAllowedBrandIds(auth()->user()); // null = all
    $brandsQ   = \App\Models\Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']);
    $brandList = $allowed === null ? $brandsQ : $brandsQ->whereIn('id', $allowed)->values();
    $pinned    = session('active_brand_id');
    $active    = $pinned ? $brandList->firstWhere('id', (int) $pinned) : null;
@endphp

<header class="sticky top-0 z-20 h-16 bg-white border-b border-surface-border flex items-center px-4 sm:px-6 lg:px-8 gap-3">
    <button class="lg:hidden ico-btn" data-action="open-sidebar" aria-label="Open menu">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
    </button>

    <div class="hidden md:flex flex-1 max-w-md">
        <button type="button" data-action="open-cmd-palette"
                class="input pl-10 text-left text-slate-400 w-full flex items-center justify-between relative">
            <span class="absolute inset-y-0 left-3 flex items-center text-slate-400">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </span>
            <span>Search clients, invoices, jobs…</span>
            <span class="font-mono text-[10px] text-slate-400 ml-2"><kbd class="border rounded px-1">Ctrl</kbd>+<kbd class="border rounded px-1">K</kbd></span>
        </button>
    </div>

    <div class="ml-auto flex items-center gap-2">
        <div class="relative">
            <button class="btn-secondary !h-10 !px-3" data-action="toggle-brand-menu">
                <span class="w-2.5 h-2.5 rounded-full" style="background-color:{{ $active->color ?? '#475569' }}"></span>
                <span class="hidden sm:inline">{{ $active->name ?? ($allowed === null ? 'All brands' : 'My brands') }}</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div id="brand-menu" class="hidden absolute right-0 mt-2 w-64 card p-2 z-30">
                <form method="POST" action="{{ route('brand.switch') }}">
                    @csrf
                    <button type="submit" name="brand_id" value="all"
                            class="w-full flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 text-left text-sm {{ ! $pinned ? 'bg-slate-50 font-medium' : '' }}">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-700"></span>
                        <span>{{ $allowed === null ? 'All brands' : 'My brands' }}</span>
                        @if (! $pinned) <span class="ml-auto text-xs text-slate-400">active</span> @endif
                    </button>
                </form>
                @foreach ($brandList as $b)
                    <form method="POST" action="{{ route('brand.switch') }}">
                        @csrf
                        <button type="submit" name="brand_id" value="{{ $b->id }}"
                                class="w-full flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 text-left text-sm {{ $active && $active->id === $b->id ? 'bg-slate-50 font-medium' : '' }}">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color:{{ $b->color }}"></span>
                            <span>{{ $b->name }}</span>
                            @if ($active && $active->id === $b->id) <span class="ml-auto text-xs text-slate-400">active</span> @endif
                        </button>
                    </form>
                @endforeach
            </div>
        </div>

        @auth
            @php
                $notif = auth()->user()->id;
                $unread = \App\Models\AppNotification::where('user_id', $notif)->whereNull('read_at')->count();
                $latest = \App\Models\AppNotification::where('user_id', $notif)->latest('id')->limit(8)->get();
            @endphp
            <div class="relative">
                <button class="ico-btn relative" data-action="toggle-notif-menu" aria-label="Notifications">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9Z"/><path d="M10 21a2 2 0 0 0 4 0"/></svg>
                    @if ($unread > 0)
                        <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold leading-[18px] text-center">{{ min(99, $unread) }}</span>
                    @endif
                </button>
                <div id="notif-menu" class="hidden absolute right-0 mt-2 w-80 card p-2 z-30 max-h-[70vh] overflow-y-auto">
                    <div class="px-3 pt-1 pb-2 border-b border-surface-border flex items-center justify-between">
                        <span class="text-sm font-semibold">Notifications</span>
                        @if ($unread > 0)
                            <form method="POST" action="{{ route('notifications.readAll') }}">
                                @csrf
                                <button type="submit" class="text-xs text-inteki-700 hover:underline">Mark all read</button>
                            </form>
                        @endif
                    </div>
                    @if ($latest->isEmpty())
                        <div class="px-3 py-6 text-center text-xs text-slate-500">No notifications yet.</div>
                    @else
                        <ul class="divide-y divide-surface-border">
                            @foreach ($latest as $n)
                                <li class="py-2">
                                    <form method="POST" action="{{ route('notifications.read', $n) }}" class="block">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-2 py-1 rounded hover:bg-slate-50 {{ $n->read_at ? 'opacity-60' : '' }}">
                                            <div class="text-sm font-medium text-slate-800">{{ $n->title }}</div>
                                            @if ($n->body) <div class="text-xs text-slate-600 truncate">{{ $n->body }}</div> @endif
                                            <div class="text-xs text-slate-500 mt-0.5">{{ $n->created_at?->diffForHumans() }}</div>
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="px-3 pt-2 border-t border-surface-border flex items-center justify-between">
                        <a href="{{ route('notifications.index') }}" class="text-xs text-inteki-700 hover:underline">View all</a>
                        <a href="{{ route('notifications.preferences') }}" class="text-xs text-slate-500 hover:underline">Preferences</a>
                    </div>
                </div>
            </div>
        @endauth

        @auth
        <div class="relative">
            <button class="ico-btn !w-10 !h-10 bg-inteki-600 text-white hover:bg-inteki-700" data-action="toggle-user-menu" aria-label="Profile">
                <span class="text-sm font-semibold">{{ auth()->user()->initials() }}</span>
            </button>
            <div id="user-menu" class="hidden absolute right-0 mt-2 w-56 card p-2 z-30">
                <div class="px-3 py-2 border-b border-surface-border">
                    <div class="text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</div>
                    <div class="text-xs text-slate-500">{{ auth()->user()->getRoleNames()->first() ?? 'Member' }}</div>
                </div>
                <a href="{{ route('profile.show') }}" class="block px-3 py-2 rounded-lg hover:bg-slate-50 text-sm">My profile</a>
                <a href="{{ route('notifications.preferences') }}" class="block px-3 py-2 rounded-lg hover:bg-slate-50 text-sm">Notification preferences</a>
                <button type="button" data-action="reopen-install" class="w-full text-left block px-3 py-2 rounded-lg hover:bg-slate-50 text-sm">Install app</button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left block px-3 py-2 rounded-lg hover:bg-slate-50 text-sm text-red-600">Sign out</button>
                </form>
            </div>
        </div>
        @endauth
    </div>
</header>
