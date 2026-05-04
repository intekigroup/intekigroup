@php
    // Static nav targets — surfaced even on empty query
    $shortcuts = [
        ['label' => 'Dashboard',         'url' => route('dashboard'),                'kbd' => 'g d'],
        ['label' => 'Clients',           'url' => route('clients.index'),            'kbd' => 'g c'],
        ['label' => 'Leads',             'url' => route('leads.index'),              'kbd' => 'g l'],
        ['label' => 'Quotations',        'url' => route('quotations.index'),         'kbd' => 'g q'],
        ['label' => 'Invoices',          'url' => route('invoices.index'),           'kbd' => 'g i'],
        ['label' => 'Payments',          'url' => route('payments.index'),           'kbd' => 'g p'],
        ['label' => 'Bank reconciliation','url' => route('reconciliation.index'),   ],
        ['label' => 'Expenses',          'url' => route('expenses.index'),           'kbd' => 'g e'],
        ['label' => 'Recurring expenses','url' => route('recurring-expenses.index')],
        ['label' => 'Suppliers',         'url' => route('suppliers.index')],
        ['label' => 'Loans',             'url' => route('loans.index')],
        ['label' => 'Projects',          'url' => route('projects.index')],
        ['label' => 'Printing jobs',     'url' => route('printing.index')],
        ['label' => 'Stock',             'url' => route('stock.index')],
        ['label' => 'Tasks',             'url' => route('tasks.index'),              'kbd' => 'g t'],
        ['label' => 'Activities',        'url' => route('activities.index')],
        ['label' => 'Communications',    'url' => route('communications.index')],
        ['label' => 'Automation',        'url' => route('automation.index')],
        ['label' => 'Approvals',         'url' => route('approvals.index'),          'kbd' => 'g a'],
        ['label' => 'Reports',           'url' => route('reports.index'),            'kbd' => 'g r'],
        ['label' => 'Cashflow forecast', 'url' => route('reports.cashflow')],
        ['label' => 'Audit log',         'url' => route('audit.index')],
        ['label' => 'Notifications',     'url' => route('notifications.index'),      'kbd' => 'g n'],
        ['label' => 'Settings',          'url' => route('settings.index'),           'kbd' => 'g s'],
        ['label' => 'Users',             'url' => route('settings.users.index')],
        ['label' => 'Roles & permissions','url' => route('settings.roles')],
    ];
@endphp

<div id="cmd-palette" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm">
    <div class="max-w-xl mx-auto mt-20 bg-white rounded-xl shadow-2xl border border-surface-border overflow-hidden">
        <div class="flex items-center gap-2 px-4 py-3 border-b border-surface-border">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-slate-400"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input id="cmd-input" type="text" autocomplete="off" placeholder="Type to search clients, invoices, leads…"
                   class="flex-1 outline-none bg-transparent text-sm placeholder-slate-400">
            <kbd class="text-[10px] text-slate-400 border border-surface-border rounded px-1.5 py-0.5">esc</kbd>
        </div>
        <div id="cmd-results" class="max-h-[60vh] overflow-y-auto p-2 text-sm">
            <div class="px-2 py-1 text-xs uppercase tracking-wide text-slate-400">Jump to</div>
            @foreach ($shortcuts as $sc)
                <a href="{{ $sc['url'] }}" data-cmd-item class="block px-3 py-2 rounded hover:bg-slate-50 flex items-center justify-between">
                    <span>{{ $sc['label'] }}</span>
                    @if (isset($sc['kbd']))
                        <kbd class="text-[10px] text-slate-500 border border-surface-border rounded px-1.5 py-0.5 font-mono">{{ $sc['kbd'] }}</kbd>
                    @endif
                </a>
            @endforeach
        </div>
        <div class="px-4 py-2 border-t border-surface-border text-[11px] text-slate-500 flex items-center justify-between">
            <span>↑↓ navigate · ↵ open · <kbd class="border rounded px-1">?</kbd> shortcuts</span>
            <span>Powered by ⌘K</span>
        </div>
    </div>
</div>

<div id="kbd-help" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm">
    <div class="max-w-md mx-auto mt-24 bg-white rounded-xl shadow-2xl border border-surface-border p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-semibold">Keyboard shortcuts</h2>
            <button data-action="close-kbd-help" class="text-slate-500 hover:text-slate-900">×</button>
        </div>
        <ul class="text-sm space-y-2">
            <li class="flex items-center justify-between"><span>Open command palette</span><span class="font-mono"><kbd class="border rounded px-1.5">Ctrl</kbd>+<kbd class="border rounded px-1.5">K</kbd></span></li>
            <li class="flex items-center justify-between"><span>Show this help</span><kbd class="border rounded px-1.5">?</kbd></li>
            <li class="flex items-center justify-between"><span>Close any overlay</span><kbd class="border rounded px-1.5">Esc</kbd></li>
            <li class="flex items-center justify-between"><span>Go to dashboard</span><span class="font-mono">g d</span></li>
            <li class="flex items-center justify-between"><span>Go to clients</span><span class="font-mono">g c</span></li>
            <li class="flex items-center justify-between"><span>Go to leads</span><span class="font-mono">g l</span></li>
            <li class="flex items-center justify-between"><span>Go to quotations</span><span class="font-mono">g q</span></li>
            <li class="flex items-center justify-between"><span>Go to invoices</span><span class="font-mono">g i</span></li>
            <li class="flex items-center justify-between"><span>Go to payments</span><span class="font-mono">g p</span></li>
            <li class="flex items-center justify-between"><span>Go to expenses</span><span class="font-mono">g e</span></li>
            <li class="flex items-center justify-between"><span>Go to tasks</span><span class="font-mono">g t</span></li>
            <li class="flex items-center justify-between"><span>Go to approvals</span><span class="font-mono">g a</span></li>
            <li class="flex items-center justify-between"><span>Go to reports</span><span class="font-mono">g r</span></li>
            <li class="flex items-center justify-between"><span>Go to notifications</span><span class="font-mono">g n</span></li>
            <li class="flex items-center justify-between"><span>Go to settings</span><span class="font-mono">g s</span></li>
        </ul>
    </div>
</div>

<script>
    (function () {
        const palette = document.getElementById('cmd-palette');
        const input   = document.getElementById('cmd-input');
        const results = document.getElementById('cmd-results');
        const kbdHelp = document.getElementById('kbd-help');
        const baseHtml = results.innerHTML;
        let activeIndex = 0;
        let abortCtl = null;
        let chord = null; // for "g x" prefixed jumps
        let chordTimer = null;

        const routes = {
            d: '{{ route('dashboard') }}',
            c: '{{ route('clients.index') }}',
            l: '{{ route('leads.index') }}',
            q: '{{ route('quotations.index') }}',
            i: '{{ route('invoices.index') }}',
            p: '{{ route('payments.index') }}',
            e: '{{ route('expenses.index') }}',
            t: '{{ route('tasks.index') }}',
            a: '{{ route('approvals.index') }}',
            r: '{{ route('reports.index') }}',
            n: '{{ route('notifications.index') }}',
            s: '{{ route('settings.index') }}',
        };

        function openPalette() {
            palette.classList.remove('hidden');
            input.value = '';
            results.innerHTML = baseHtml;
            activeIndex = 0;
            updateActive();
            setTimeout(() => input.focus(), 30);
        }
        function closePalette() { palette.classList.add('hidden'); }
        function openHelp()     { kbdHelp.classList.remove('hidden'); }
        function closeHelp()    { kbdHelp.classList.add('hidden'); }

        function updateActive() {
            const items = results.querySelectorAll('[data-cmd-item]');
            items.forEach((el, i) => el.classList.toggle('bg-slate-100', i === activeIndex));
            const sel = items[activeIndex];
            if (sel) sel.scrollIntoView({ block: 'nearest' });
        }

        async function search(q) {
            if (abortCtl) abortCtl.abort();
            abortCtl = new AbortController();
            if (q.trim().length < 2) {
                results.innerHTML = baseHtml;
                activeIndex = 0;
                updateActive();
                return;
            }
            try {
                const res = await fetch('/api/search?q=' + encodeURIComponent(q), { signal: abortCtl.signal });
                const data = await res.json();
                let html = '';
                (data.groups || []).forEach(g => {
                    html += `<div class="px-2 pt-2 pb-1 text-xs uppercase tracking-wide text-slate-400">${g.kind}</div>`;
                    g.items.forEach(it => {
                        html += `<a href="${it.url}" data-cmd-item class="block px-3 py-2 rounded hover:bg-slate-50">
                            <div class="text-slate-800">${it.label}</div>
                            <div class="text-xs text-slate-500">${it.sublabel}</div>
                        </a>`;
                    });
                });
                results.innerHTML = html || '<div class="px-3 py-6 text-center text-xs text-slate-500">No matches.</div>';
                activeIndex = 0;
                updateActive();
            } catch (e) { /* aborted */ }
        }

        document.addEventListener('keydown', (e) => {
            // ⌘K / Ctrl+K — toggle palette
            if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
                e.preventDefault();
                palette.classList.contains('hidden') ? openPalette() : closePalette();
                return;
            }
            // Esc closes overlays
            if (e.key === 'Escape') {
                closePalette();
                closeHelp();
                return;
            }
            // ?, but not when typing in inputs
            if (e.key === '?' && !['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) {
                e.preventDefault();
                openHelp();
                return;
            }
            // 'g x' chords (gmail-style) when not focused in input/textarea
            if (! ['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName) && palette.classList.contains('hidden')) {
                if (chord === 'g' && routes[e.key]) {
                    chord = null; clearTimeout(chordTimer);
                    window.location.href = routes[e.key];
                    return;
                }
                if (e.key === 'g') {
                    chord = 'g';
                    clearTimeout(chordTimer);
                    chordTimer = setTimeout(() => chord = null, 1200);
                    return;
                }
            }
            // Palette nav keys
            if (! palette.classList.contains('hidden')) {
                const items = results.querySelectorAll('[data-cmd-item]');
                if (e.key === 'ArrowDown') { e.preventDefault(); activeIndex = Math.min(items.length - 1, activeIndex + 1); updateActive(); }
                if (e.key === 'ArrowUp')   { e.preventDefault(); activeIndex = Math.max(0, activeIndex - 1); updateActive(); }
                if (e.key === 'Enter')     {
                    e.preventDefault();
                    const a = items[activeIndex];
                    if (a) window.location.href = a.getAttribute('href');
                }
            }
        });

        document.addEventListener('click', (e) => {
            if (e.target.closest('[data-action="open-cmd-palette"]')) { e.preventDefault(); openPalette(); return; }
            if (e.target.closest('[data-action="close-kbd-help"]')) { closeHelp(); }
            if (palette && !palette.classList.contains('hidden') && e.target === palette) closePalette();
            if (kbdHelp && !kbdHelp.classList.contains('hidden') && e.target === kbdHelp) closeHelp();
        });

        let debounce;
        input?.addEventListener('input', (e) => {
            clearTimeout(debounce);
            debounce = setTimeout(() => search(e.target.value), 150);
        });
    })();
</script>
