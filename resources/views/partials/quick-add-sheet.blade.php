<div id="quick-add-sheet" class="hidden fixed inset-0 z-40 lg:hidden">
    <div class="absolute inset-0 bg-slate-900/50" data-action="close-quick-add"></div>
    <div class="absolute bottom-0 inset-x-0 bg-white rounded-t-2xl p-4 pb-6 max-h-[80vh] overflow-y-auto">
        <div class="w-12 h-1 bg-slate-200 rounded-full mx-auto mb-4"></div>
        <h3 class="text-base font-semibold mb-3">Quick add</h3>
        <div class="grid grid-cols-3 gap-2">
            @php
                $quick = [
                    ['label' => 'Lead',        'icon' => 'spark',     'route' => 'leads.create'],
                    ['label' => 'Client',      'icon' => 'users',     'route' => 'clients.create'],
                    ['label' => 'Quotation',   'icon' => 'doc',       'route' => 'quotations.create'],
                    ['label' => 'Invoice',     'icon' => 'receipt',   'route' => 'invoices.create'],
                    ['label' => 'Payment',     'icon' => 'cash',      'route' => 'payments.create'],
                    ['label' => 'Expense',     'icon' => 'wallet',    'route' => 'expenses.create'],
                    ['label' => 'Activity',    'icon' => 'clipboard', 'route' => 'activities.create'],
                    ['label' => 'Print Job',   'icon' => 'printer',   'route' => 'printing.create'],
                    ['label' => 'Event',       'icon' => 'envelope',  'route' => 'invitepro.events.create'],
                ];
            @endphp
            @foreach ($quick as $q)
                @php $href = \Illuminate\Support\Facades\Route::has($q['route']) ? route($q['route']) : '#'; @endphp
                <a href="{{ $href }}" class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-xl border border-surface-border hover:bg-slate-50">
                    <span class="w-10 h-10 grid place-items-center rounded-lg bg-inteki-50 text-inteki-700">
                        <x-icon :name="$q['icon']" class="w-5 h-5"/>
                    </span>
                    <span class="text-xs font-medium text-slate-700">{{ $q['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
</div>
