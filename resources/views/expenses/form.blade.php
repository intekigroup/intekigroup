@extends('layouts.app')

@section('title', $expense->exists ? 'Edit expense' : 'New expense')

@section('content')
    @php
        $isEdit = $expense->exists;
        $action = $isEdit ? route('expenses.update', $expense) : route('expenses.store');
        $existingAllocs = old('allocations', $allocations);
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit expense' : 'New expense' }}</h1>
            <p class="text-sm text-slate-500">{{ $isEdit ? $expense->number : 'A number is generated from the selected brand on save.' }}</p>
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
            <h2 class="text-base font-semibold">Header</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Brand *</label>
                    <select name="brand_id" class="select" required>
                        <option value="">— Select brand —</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected(old('brand_id', $expense->brand_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Expense type *</label>
                    <select name="expense_type" class="select" required id="expense-type-select">
                        @foreach ($types as $val => $label)
                            <option value="{{ $val }}" @selected(old('expense_type', $expense->expense_type ?: 'general') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="expense-event-picker"
                     @if (old('expense_type', $expense->expense_type) !== 'invitepro_event') style="display:none" @endif>
                    <label class="text-sm text-slate-600">InvitePro event *</label>
                    <select name="event_id" class="select">
                        <option value="">— Select event —</option>
                        @foreach ($events as $ev)
                            <option value="{{ $ev->id }}"
                                @selected(old('event_id', $expense->allocatable_type === \App\Models\InviteProEvent::class ? $expense->allocatable_id : null) == $ev->id)>
                                {{ $ev->number }} — {{ $ev->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach ($statuses as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $expense->status ?: 'pending_approval') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Category</label>
                    <select name="category_id" class="select">
                        <option value="">— Uncategorised —</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected(old('category_id', $expense->category_id) == $c->id)>{{ $c->name }} ({{ $c->group }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Supplier</label>
                    <select name="supplier_id" class="select">
                        <option value="">—</option>
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}" @selected(old('supplier_id', $expense->supplier_id) == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Linked staff</label>
                    <select name="staff_id" class="select">
                        <option value="">—</option>
                        @foreach ($staff as $s)
                            <option value="{{ $s->id }}" @selected(old('staff_id', $expense->staff_id) == $s->id)>{{ $s->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Date *</label>
                    <input type="date" name="expense_date" value="{{ old('expense_date', optional($expense->expense_date)->format('Y-m-d') ?: $expense->expense_date) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Currency *</label>
                    <input type="text" name="currency" value="{{ old('currency', $expense->currency ?: 'TZS') }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Amount *</label>
                    <input type="number" min="0.01" step="0.01" name="amount" value="{{ old('amount', $expense->amount) }}" class="input" required id="amount-input">
                </div>
                <div class="sm:col-span-3">
                    <label class="text-sm text-slate-600">Description *</label>
                    <input type="text" name="description" value="{{ old('description', $expense->description) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Tax amount</label>
                    <input type="number" min="0" step="0.01" name="tax_amount" value="{{ old('tax_amount', $expense->tax_amount ?? 0) }}" class="input">
                </div>
                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="tax_included" value="0">
                        <input type="checkbox" name="tax_included" value="1" @checked(old('tax_included', $expense->tax_included))>
                        <span class="text-sm text-slate-700">Tax included in amount</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold">Multi-brand allocation</h2>
                    <p class="text-xs text-slate-500">Optional. Split the expense across brands if it serves more than one. Allocations may not exceed the total amount.</p>
                </div>
                <button type="button" class="btn-secondary" data-action="add-alloc">+ Add brand split</button>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table" id="allocs-table">
                    <thead>
                        <tr>
                            <th>Brand</th>
                            <th class="text-right">Amount</th>
                            <th>Notes</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($existingAllocs as $i => $alloc)
                            <tr class="alloc-row">
                                <td>
                                    <select name="allocations[{{ $i }}][brand_id]" class="select">
                                        <option value="">— Select brand —</option>
                                        @foreach ($brands as $b)
                                            <option value="{{ $b->id }}" @selected(($alloc['brand_id'] ?? null) == $b->id)>{{ $b->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" min="0" step="0.01" name="allocations[{{ $i }}][amount]" value="{{ $alloc['amount'] ?? 0 }}" class="input alloc-amount"></td>
                                <td><input type="text" name="allocations[{{ $i }}][notes]" value="{{ $alloc['notes'] ?? '' }}" class="input"></td>
                                <td><button type="button" class="ico-btn text-red-600 hover:bg-red-50" data-action="remove-alloc">×</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td class="text-right text-sm text-slate-500">Allocated</td>
                            <td class="text-right tabular-nums" id="alloc-total">0.00</td>
                            <td colspan="2" class="text-sm" id="alloc-status"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card card-pad">
            <label class="text-sm text-slate-600">Notes</label>
            <textarea name="notes" class="input textarea" rows="3">{{ old('notes', $expense->notes) }}</textarea>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('expenses.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create expense' }}</button>
        </div>
    </form>

    <script>
        (function () {
            const tbody  = document.querySelector('#allocs-table tbody');
            const totalCell  = document.getElementById('alloc-total');
            const statusCell = document.getElementById('alloc-status');
            const amountInput = document.getElementById('amount-input');
            const fmt = (n) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2 }).format(n);
            const brandOptions = `@foreach ($brands as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach`;

            function template(idx) {
                return `
                    <tr class="alloc-row">
                        <td><select name="allocations[${idx}][brand_id]" class="select"><option value="">— Select brand —</option>${brandOptions}</select></td>
                        <td><input type="number" min="0" step="0.01" name="allocations[${idx}][amount]" value="0" class="input alloc-amount"></td>
                        <td><input type="text" name="allocations[${idx}][notes]" class="input"></td>
                        <td><button type="button" class="ico-btn text-red-600 hover:bg-red-50" data-action="remove-alloc">×</button></td>
                    </tr>`;
            }

            function recalc() {
                let sum = 0;
                tbody.querySelectorAll('.alloc-amount').forEach((el) => sum += parseFloat(el.value) || 0);
                const amount = parseFloat(amountInput.value) || 0;
                totalCell.textContent = fmt(sum);
                if (sum > amount + 0.01) {
                    statusCell.textContent = `Over-allocated by ${fmt(sum - amount)}`;
                    statusCell.className = 'text-sm text-red-700';
                } else if (Math.abs(sum - amount) < 0.01 && sum > 0) {
                    statusCell.textContent = 'Fully allocated';
                    statusCell.className = 'text-sm text-emerald-700';
                } else if (sum > 0) {
                    statusCell.textContent = `Remaining ${fmt(amount - sum)}`;
                    statusCell.className = 'text-sm text-slate-500';
                } else {
                    statusCell.textContent = 'No splits — full amount stays on the primary brand';
                    statusCell.className = 'text-sm text-slate-500';
                }
            }

            function reindex() {
                tbody.querySelectorAll('.alloc-row').forEach((row, i) => {
                    row.querySelectorAll('input, select').forEach((el) => {
                        el.name = el.name.replace(/allocations\[\d+\]/, `allocations[${i}]`);
                    });
                });
            }

            document.addEventListener('click', (e) => {
                const add = e.target.closest('[data-action="add-alloc"]');
                if (add) {
                    const idx = tbody.querySelectorAll('.alloc-row').length;
                    tbody.insertAdjacentHTML('beforeend', template(idx));
                    recalc();
                    return;
                }
                const rm = e.target.closest('[data-action="remove-alloc"]');
                if (rm) {
                    rm.closest('tr').remove();
                    reindex();
                    recalc();
                }
            });

            document.addEventListener('input', (e) => {
                if (e.target.matches('.alloc-amount, #amount-input')) recalc();
            });

            recalc();
        })();

        (function () {
            const sel    = document.getElementById('expense-type-select');
            const picker = document.getElementById('expense-event-picker');
            if (!sel || !picker) return;
            const sync = () => { picker.style.display = sel.value === 'invitepro_event' ? '' : 'none'; };
            sel.addEventListener('change', sync);
            sync();
        })();
    </script>
@endsection
