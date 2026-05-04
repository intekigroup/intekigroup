@extends('layouts.app')

@section('title', $job->exists ? 'Edit printing job' : 'New printing job')

@section('content')
    @php
        $isEdit = $job->exists;
        $action = $isEdit ? route('printing.update', $job) : route('printing.store');
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit printing job' : 'New printing job' }}</h1>
            <p class="text-sm text-slate-500">{{ $isEdit ? $job->number : 'A number is generated from the selected brand on save.' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <div class="font-medium mb-1">Please fix the following:</div>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $action }}" class="space-y-5">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Job</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Title *</label>
                    <input type="text" name="title" value="{{ old('title', $job->title) }}" class="input" placeholder="e.g. Outdoor backlit signage – main entrance" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand *</label>
                    <select name="brand_id" class="select" required>
                        <option value="">— Select brand —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $job->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Client *</label>
                    <select name="client_id" class="select" required>
                        <option value="">— Select client —</option>
                        @foreach ($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $job->client_id) == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Service</label>
                    <select name="service_id" class="select">
                        <option value="">—</option>
                        @foreach ($services as $s)
                            <option value="{{ $s->id }}" @selected(old('service_id', $job->service_id) == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Service type *</label>
                    <input type="text" name="service_type" value="{{ old('service_type', $job->service_type) }}" class="input" placeholder="signage, banner, branding…" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Quantity *</label>
                    <input type="number" min="0" step="0.01" name="quantity" value="{{ old('quantity', $job->quantity ?? 1) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Size</label>
                    <input type="text" name="size" value="{{ old('size', $job->size) }}" class="input" placeholder="e.g. 3m × 1.2m">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Material</label>
                    <input type="text" name="material" value="{{ old('material', $job->material) }}" class="input" placeholder="ACP, flex, vinyl…">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Deadline</label>
                    <input type="datetime-local" name="deadline" value="{{ old('deadline', optional($job->deadline)->format('Y-m-d\TH:i') ?: $job->deadline) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Priority *</label>
                    <select name="priority" class="select" required>
                        @foreach ($priorities as $val => $label)
                            <option value="{{ $val }}" @selected(old('priority', $job->priority ?: 'normal') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach ($statuses as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $job->status ?: 'new_request') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Location (for installation/delivery)</label>
                    <input type="text" name="location" value="{{ old('location', $job->location) }}" class="input">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-surface-border">
                @php
                    $flags = [
                        'design_required'       => 'Design required',
                        'installation_required' => 'Installation required',
                        'delivery_required'     => 'Delivery required',
                    ];
                @endphp
                @foreach ($flags as $name => $label)
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="{{ $name }}" value="0">
                        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $job->{$name} ?? false))>
                        <span class="text-sm text-slate-700">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Fulfillment</h2>
            @php $fulfillment = old('fulfillment', $job->fulfillment ?: 'in_house'); @endphp
            <div class="flex flex-wrap gap-3 text-sm">
                <label class="flex items-center gap-2">
                    <input type="radio" name="fulfillment" value="in_house"   @checked($fulfillment === 'in_house')   data-fulfill>
                    <span>In-house (consume from stock)</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="radio" name="fulfillment" value="outsourced" @checked($fulfillment === 'outsourced') data-fulfill>
                    <span>Outsourced (supplier handles production)</span>
                </label>
            </div>
            <div data-show-when="outsourced" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="text-sm text-slate-600">Supplier *</label>
                    <select name="outsourced_supplier_id" class="select">
                        <option value="">— Pick a supplier —</option>
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}" @selected(old('outsourced_supplier_id', $job->outsourced_supplier_id) == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Outsource cost (TZS) *</label>
                    <input type="number" step="0.01" min="0" name="outsourced_cost" value="{{ old('outsourced_cost', (float) ($job->outsourced_cost ?? 0)) }}" class="input font-mono">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Supplier invoice ref</label>
                    <input type="text" name="outsourced_invoice_ref" value="{{ old('outsourced_invoice_ref', $job->outsourced_invoice_ref) }}" class="input" placeholder="Their invoice / GRN no.">
                </div>
                <div class="sm:col-span-3 text-xs text-slate-500">
                    On save, an Expense (supplier_bill, allocation_type=printing_job, status=pending_approval) is auto-created and linked. The in-house material breakdown is hidden — only the Outsource cost feeds totals.
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Assignments</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Designer</label>
                    <select name="designer_id" class="select">
                        <option value="">— Unassigned —</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" @selected(old('designer_id', $job->designer_id) == $s->id)>{{ $s->full_name }}{{ $s->position ? ' · ' . $s->position : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Production staff</label>
                    <select name="production_staff_id" class="select">
                        <option value="">— Unassigned —</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" @selected(old('production_staff_id', $job->production_staff_id) == $s->id)>{{ $s->full_name }}{{ $s->position ? ' · ' . $s->position : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Installer</label>
                    <select name="installer_id" class="select">
                        <option value="">— Unassigned —</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" @selected(old('installer_id', $job->installer_id) == $s->id)>{{ $s->full_name }}{{ $s->position ? ' · ' . $s->position : '' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Cost & price</h2>
            <div data-show-when="in_house" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @php
                    $costs = [
                        'material_cost'     => 'Material',
                        'labour_cost'       => 'Labour',
                        'transport_cost'    => 'Transport',
                        'design_cost'       => 'Design',
                        'installation_cost' => 'Installation',
                        'other_cost'        => 'Other',
                    ];
                @endphp
                @foreach ($costs as $name => $label)
                    <div>
                        <label class="text-sm text-slate-600">{{ $label }}</label>
                        <input type="number" min="0" step="0.01" name="{{ $name }}" value="{{ old($name, $job->{$name} ?? 0) }}" class="input cost-input">
                    </div>
                @endforeach
            </div>
            <div data-show-when="outsourced" class="text-xs text-slate-500">
                In-house cost lines are skipped — total cost = supplier outsource cost above.
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-surface-border">
                <div>
                    <label class="text-sm text-slate-600">Total cost</label>
                    <input type="text" id="total-cost" class="input bg-slate-50" value="0.00" readonly>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Selling price *</label>
                    <input type="number" min="0" step="0.01" name="selling_price" id="selling-price" value="{{ old('selling_price', $job->selling_price ?? 0) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Expected profit</label>
                    <input type="text" id="expected-profit" class="input bg-slate-50 font-medium" value="0.00" readonly>
                </div>
            </div>
        </div>

        <div class="card card-pad">
            <label class="text-sm text-slate-600">Notes</label>
            <textarea name="notes" class="input textarea" rows="3">{{ old('notes', $job->notes) }}</textarea>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('printing.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create job' }}</button>
        </div>
    </form>

    <script>
        (function () {
            const fmt = (n) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2 }).format(n);
            const totalCell  = document.getElementById('total-cost');
            const profitCell = document.getElementById('expected-profit');
            const sellInput  = document.getElementById('selling-price');

            function recalc() {
                let sum = 0;
                document.querySelectorAll('.cost-input').forEach((el) => sum += parseFloat(el.value) || 0);
                const sell = parseFloat(sellInput.value) || 0;
                totalCell.value  = fmt(sum);
                const profit = sell - sum;
                profitCell.value = fmt(profit);
                profitCell.classList.toggle('text-red-700', profit < 0);
                profitCell.classList.toggle('text-emerald-700', profit >= 0);
            }

            document.addEventListener('input', (e) => {
                if (e.target.matches('.cost-input, #selling-price, [name="outsourced_cost"]')) recalc();
            });

            function syncFulfillment() {
                const mode = document.querySelector('[name="fulfillment"]:checked')?.value || 'in_house';
                document.querySelectorAll('[data-show-when]').forEach((el) => {
                    el.style.display = (el.dataset.showWhen === mode) ? '' : 'none';
                });
                if (mode === 'outsourced') {
                    // Use outsourced cost as the only cost line for live recalc.
                    document.querySelectorAll('.cost-input').forEach((el) => el.value = 0);
                    const out = parseFloat(document.querySelector('[name="outsourced_cost"]')?.value) || 0;
                    const sell = parseFloat(sellInput.value) || 0;
                    totalCell.value  = fmt(out);
                    const profit = sell - out;
                    profitCell.value = fmt(profit);
                    profitCell.classList.toggle('text-red-700', profit < 0);
                    profitCell.classList.toggle('text-emerald-700', profit >= 0);
                } else {
                    recalc();
                }
            }
            document.querySelectorAll('[data-fulfill]').forEach((el) => el.addEventListener('change', syncFulfillment));
            syncFulfillment();
        })();
    </script>
@endsection
