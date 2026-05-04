@extends('layouts.app')

@section('title', $invoice->exists ? 'Edit invoice' : 'New invoice')

@section('content')
    @php
        $isEdit = $invoice->exists;
        $action = $isEdit ? route('invoices.update', $invoice) : route('invoices.store');
        $existingItems = old('items', $items);
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit invoice' : 'New invoice' }}</h1>
            <p class="text-sm text-slate-500">{{ $isEdit ? $invoice->number : 'Number is generated from the selected brand and type on save.' }}</p>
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

    <form method="POST" action="{{ $action }}" class="space-y-5" id="invoice-form">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Header</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Type *</label>
                    <select name="invoice_type" class="select" required>
                        @foreach ($types as $val => $label)
                            <option value="{{ $val }}" @selected(old('invoice_type', $invoice->invoice_type ?: 'invoice') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand *</label>
                    <select name="brand_id" class="select" required>
                        <option value="">— Select brand —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $invoice->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Client *</label>
                    <select name="client_id" class="select" required>
                        <option value="">— Select client —</option>
                        @foreach ($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id', $invoice->client_id) == $c->id)>{{ $c->name }} ({{ $c->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Invoice date *</label>
                    <input type="date" name="invoice_date" value="{{ old('invoice_date', optional($invoice->invoice_date)->format('Y-m-d') ?: $invoice->invoice_date) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Due date *</label>
                    <input type="date" name="due_date" value="{{ old('due_date', optional($invoice->due_date)->format('Y-m-d') ?: $invoice->due_date) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Currency *</label>
                    <input type="text" name="currency" value="{{ old('currency', $invoice->currency ?: 'TZS') }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Allocation *</label>
                    <select name="allocation_type" class="select" required id="invoice-allocation-type">
                        @foreach ($allocations as $val => $label)
                            <option value="{{ $val }}" @selected(old('allocation_type', $invoice->allocation_type ?: 'general') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="invoice-event-picker"
                     @if (old('allocation_type', $invoice->allocation_type) !== 'invitepro_event') style="display:none" @endif>
                    <label class="text-sm text-slate-600">InvitePro event *</label>
                    <select name="event_id" class="select">
                        <option value="">— Select event —</option>
                        @foreach ($events as $ev)
                            <option value="{{ $ev->id }}" data-brand="{{ $ev->brand_id }}" data-client="{{ $ev->client_id }}"
                                @selected(old('event_id', $invoice->allocatable_type === \App\Models\InviteProEvent::class ? $invoice->allocatable_id : null) == $ev->id)>
                                {{ $ev->number }} — {{ $ev->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach ($statuses as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $invoice->status ?: 'draft') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Required advance</label>
                    <input type="number" min="0" step="0.01" name="required_advance" value="{{ old('required_advance', $invoice->required_advance ?? 0) }}" class="input">
                </div>
                @if ($invoice->quotation_id)
                    <input type="hidden" name="quotation_id" value="{{ $invoice->quotation_id }}">
                @endif
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold">Line items</h2>
                <button type="button" class="btn-secondary" data-action="add-line">+ Add line</button>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table" id="lines-table">
                    <thead>
                        <tr>
                            <th class="w-[28%]">Item</th>
                            <th class="w-[20%]">Description</th>
                            <th>Unit</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Discount</th>
                            <th>Tax %</th>
                            <th class="text-right">Line total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($existingItems as $i => $item)
                            <tr class="line-row">
                                <td>
                                    <input type="text" name="items[{{ $i }}][name]" value="{{ $item['name'] ?? '' }}" class="input" placeholder="Item name" required>
                                    <input type="hidden" name="items[{{ $i }}][service_id]" value="{{ $item['service_id'] ?? '' }}">
                                </td>
                                <td><input type="text" name="items[{{ $i }}][description]" value="{{ $item['description'] ?? '' }}" class="input"></td>
                                <td><input type="text" name="items[{{ $i }}][unit]" value="{{ $item['unit'] ?? 'pcs' }}" class="input"></td>
                                <td><input type="number" min="0" step="0.01" name="items[{{ $i }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" class="input" data-role="qty"></td>
                                <td><input type="number" min="0" step="0.01" name="items[{{ $i }}][unit_price]" value="{{ $item['unit_price'] ?? 0 }}" class="input" data-role="price"></td>
                                <td><input type="number" min="0" step="0.01" name="items[{{ $i }}][discount]" value="{{ $item['discount'] ?? 0 }}" class="input" data-role="discount"></td>
                                <td><input type="number" min="0" step="0.01" max="100" name="items[{{ $i }}][tax_rate]" value="{{ $item['tax_rate'] ?? 0 }}" class="input" data-role="tax"></td>
                                <td class="text-right tabular-nums" data-role="line-total">0.00</td>
                                <td><button type="button" class="ico-btn text-red-600 hover:bg-red-50" data-action="remove-line">×</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-pad">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Terms</label>
                    <textarea name="terms" class="input textarea" rows="3">{{ old('terms', $invoice->terms) }}</textarea>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Notes</label>
                    <textarea name="notes" class="input textarea" rows="3">{{ old('notes', $invoice->notes) }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Payment instructions</label>
                    <textarea name="payment_instructions" class="input textarea" rows="2">{{ old('payment_instructions', $invoice->payment_instructions) }}</textarea>
                    <p class="text-xs text-slate-500 mt-1">Tip: pre-filled from the brand's bank/mobile-money settings on first save.</p>
                </div>
            </div>
        </div>

        <div class="card card-pad">
            <div class="flex flex-col items-end gap-1 text-sm">
                <div class="flex justify-between w-full sm:w-72"><span class="text-slate-500">Subtotal</span><span class="tabular-nums" id="totals-subtotal">0.00</span></div>
                <div class="flex justify-between w-full sm:w-72"><span class="text-slate-500">Discount</span><span class="tabular-nums" id="totals-discount">0.00</span></div>
                <div class="flex justify-between w-full sm:w-72"><span class="text-slate-500">Tax</span><span class="tabular-nums" id="totals-tax">0.00</span></div>
                <div class="flex justify-between w-full sm:w-72 pt-2 border-t border-surface-border font-semibold text-base">
                    <span>Grand total</span><span class="tabular-nums" id="totals-grand">0.00</span>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('invoices.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create invoice' }}</button>
        </div>
    </form>

    <script>
        (function () {
            const tbody = document.querySelector('#lines-table tbody');
            const fmt = (n) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n);

            function rowTemplate(idx) {
                return `
                    <tr class="line-row">
                        <td>
                            <input type="text" name="items[${idx}][name]" class="input" placeholder="Item name" required>
                            <input type="hidden" name="items[${idx}][service_id]">
                        </td>
                        <td><input type="text" name="items[${idx}][description]" class="input"></td>
                        <td><input type="text" name="items[${idx}][unit]" value="pcs" class="input"></td>
                        <td><input type="number" min="0" step="0.01" name="items[${idx}][quantity]" value="1" class="input" data-role="qty"></td>
                        <td><input type="number" min="0" step="0.01" name="items[${idx}][unit_price]" value="0" class="input" data-role="price"></td>
                        <td><input type="number" min="0" step="0.01" name="items[${idx}][discount]" value="0" class="input" data-role="discount"></td>
                        <td><input type="number" min="0" step="0.01" max="100" name="items[${idx}][tax_rate]" value="0" class="input" data-role="tax"></td>
                        <td class="text-right tabular-nums" data-role="line-total">0.00</td>
                        <td><button type="button" class="ico-btn text-red-600 hover:bg-red-50" data-action="remove-line">×</button></td>
                    </tr>`;
            }

            function recalc() {
                let subtotal = 0, discount = 0, tax = 0;
                tbody.querySelectorAll('tr.line-row').forEach((row) => {
                    const q = parseFloat(row.querySelector('[data-role="qty"]').value)      || 0;
                    const p = parseFloat(row.querySelector('[data-role="price"]').value)    || 0;
                    const d = parseFloat(row.querySelector('[data-role="discount"]').value) || 0;
                    const r = parseFloat(row.querySelector('[data-role="tax"]').value)      || 0;
                    const line = Math.max(0, (q * p) - d);
                    const taxAmt = Math.round(line * r) / 100;
                    row.querySelector('[data-role="line-total"]').textContent = fmt(line + taxAmt);
                    subtotal += q * p;
                    discount += d;
                    tax      += taxAmt;
                });
                document.getElementById('totals-subtotal').textContent = fmt(subtotal);
                document.getElementById('totals-discount').textContent = fmt(discount);
                document.getElementById('totals-tax').textContent      = fmt(tax);
                document.getElementById('totals-grand').textContent    = fmt(subtotal - discount + tax);
            }

            function reindex() {
                tbody.querySelectorAll('tr.line-row').forEach((row, i) => {
                    row.querySelectorAll('input').forEach((inp) => {
                        inp.name = inp.name.replace(/items\[\d+\]/, `items[${i}]`);
                    });
                });
            }

            document.addEventListener('click', (e) => {
                const add = e.target.closest('[data-action="add-line"]');
                if (add) {
                    const idx = tbody.querySelectorAll('tr.line-row').length;
                    tbody.insertAdjacentHTML('beforeend', rowTemplate(idx));
                    recalc();
                    return;
                }
                const rm = e.target.closest('[data-action="remove-line"]');
                if (rm) {
                    const rows = tbody.querySelectorAll('tr.line-row');
                    if (rows.length > 1) {
                        rm.closest('tr').remove();
                        reindex();
                        recalc();
                    }
                }
            });

            document.addEventListener('input', (e) => {
                if (e.target.closest('#lines-table')) recalc();
            });

            recalc();
        })();

        (function () {
            const sel    = document.getElementById('invoice-allocation-type');
            const picker = document.getElementById('invoice-event-picker');
            if (!sel || !picker) return;
            const sync = () => { picker.style.display = sel.value === 'invitepro_event' ? '' : 'none'; };
            sel.addEventListener('change', sync);
            sync();
        })();
    </script>
@endsection
