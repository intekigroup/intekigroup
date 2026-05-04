@extends('layouts.app')

@section('title', $brand->name . ' settings')

@section('content')
    @php
        $banks  = old('bank_accounts', $brand->bank_accounts ?? []);
        $monies = old('mobile_money',  $brand->mobile_money  ?? []);
        if (empty($banks))  $banks  = [['bank' => '', 'account_no' => '', 'account_name' => '', 'swift' => '']];
        if (empty($monies)) $monies = [['provider' => '', 'number' => '', 'account_name' => '']];
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('settings.brands.index') }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full" style="background-color:{{ $brand->color }}"></span>
            <div>
                <h1 class="text-xl sm:text-2xl">{{ $brand->name }}</h1>
                <p class="text-sm text-slate-500">Code <span class="font-mono">{{ $brand->code }}</span> · {{ ucfirst($brand->type) }}</p>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.brands.update', $brand) }}" class="space-y-5">
        @csrf @method('PUT')

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Profile</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Display name *</label>
                    <input type="text" name="name" value="{{ old('name', $brand->name) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Legal name</label>
                    <input type="text" name="legal_name" value="{{ old('legal_name', $brand->legal_name) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Type *</label>
                    <input type="text" name="type" value="{{ old('type', $brand->type) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Brand colour *</label>
                    <input type="color" name="color" value="{{ old('color', $brand->color) }}" class="input h-11" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $brand->phone) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Email</label>
                    <input type="email" name="email" value="{{ old('email', $brand->email) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Website</label>
                    <input type="text" name="website" value="{{ old('website', $brand->website) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Address</label>
                    <input type="text" name="address" value="{{ old('address', $brand->address) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">TIN</label>
                    <input type="text" name="tin" value="{{ old('tin', $brand->tin) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">VRN</label>
                    <input type="text" name="vrn" value="{{ old('vrn', $brand->vrn) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Sort order</label>
                    <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $brand->sort_order ?? 0) }}" class="input">
                </div>
                <div class="flex items-center pt-6">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active))>
                        <span class="text-sm text-slate-700">Active (selectable on new records)</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Document prefixes & senders</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Invoice prefix *</label>
                    <input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $brand->invoice_prefix) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Proforma prefix *</label>
                    <input type="text" name="proforma_prefix" value="{{ old('proforma_prefix', $brand->proforma_prefix) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Receipt prefix *</label>
                    <input type="text" name="receipt_prefix" value="{{ old('receipt_prefix', $brand->receipt_prefix) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">WhatsApp sender</label>
                    <input type="text" name="whatsapp_sender" value="{{ old('whatsapp_sender', $brand->whatsapp_sender) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">SMS sender ID</label>
                    <input type="text" name="sms_sender" value="{{ old('sms_sender', $brand->sms_sender) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold">Bank accounts</h2>
                <button type="button" class="btn-secondary !h-8" data-action="add-bank">+ Add bank</button>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table" id="banks-table">
                    <thead>
                        <tr><th>Bank</th><th>Account no.</th><th>Account name</th><th>SWIFT/BIC</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($banks as $i => $row)
                            <tr class="bank-row">
                                <td><input type="text" name="bank_accounts[{{ $i }}][bank]" value="{{ $row['bank'] ?? '' }}" class="input"></td>
                                <td><input type="text" name="bank_accounts[{{ $i }}][account_no]" value="{{ $row['account_no'] ?? '' }}" class="input font-mono"></td>
                                <td><input type="text" name="bank_accounts[{{ $i }}][account_name]" value="{{ $row['account_name'] ?? '' }}" class="input"></td>
                                <td><input type="text" name="bank_accounts[{{ $i }}][swift]" value="{{ $row['swift'] ?? '' }}" class="input font-mono"></td>
                                <td><button type="button" class="ico-btn text-red-600 hover:bg-red-50" data-action="remove-bank">×</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold">Mobile money</h2>
                <button type="button" class="btn-secondary !h-8" data-action="add-money">+ Add line</button>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table" id="moneys-table">
                    <thead>
                        <tr><th>Provider</th><th>Number</th><th>Account name</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($monies as $i => $row)
                            <tr class="money-row">
                                <td><input type="text" name="mobile_money[{{ $i }}][provider]" value="{{ $row['provider'] ?? '' }}" class="input" placeholder="M-Pesa, Airtel Money…"></td>
                                <td><input type="text" name="mobile_money[{{ $i }}][number]" value="{{ $row['number'] ?? '' }}" class="input"></td>
                                <td><input type="text" name="mobile_money[{{ $i }}][account_name]" value="{{ $row['account_name'] ?? '' }}" class="input"></td>
                                <td><button type="button" class="ico-btn text-red-600 hover:bg-red-50" data-action="remove-money">×</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Default invoice text</h2>
            <div>
                <label class="text-sm text-slate-600">Payment instructions</label>
                <textarea name="payment_instructions" class="input textarea" rows="3" placeholder="Pay to NMB Bank · A/C 50510143781 · …">{{ old('payment_instructions', $brand->payment_instructions) }}</textarea>
                <p class="text-xs text-slate-500 mt-1">Auto-fills the payment-instructions field on new invoices for this brand.</p>
            </div>
            <div>
                <label class="text-sm text-slate-600">Default terms</label>
                <textarea name="default_terms" class="input textarea" rows="3">{{ old('default_terms', $brand->default_terms) }}</textarea>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('settings.brands.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">Save changes</button>
        </div>
    </form>

    <script>
        (function () {
            function reindex(table, prefix) {
                table.querySelectorAll('tbody tr').forEach((row, i) => {
                    row.querySelectorAll('input').forEach((inp) => {
                        inp.name = inp.name.replace(new RegExp(`${prefix}\\[\\d+\\]`), `${prefix}[${i}]`);
                    });
                });
            }
            function bankTemplate(i) {
                return `<tr class="bank-row">
                    <td><input type="text" name="bank_accounts[${i}][bank]" class="input"></td>
                    <td><input type="text" name="bank_accounts[${i}][account_no]" class="input font-mono"></td>
                    <td><input type="text" name="bank_accounts[${i}][account_name]" class="input"></td>
                    <td><input type="text" name="bank_accounts[${i}][swift]" class="input font-mono"></td>
                    <td><button type="button" class="ico-btn text-red-600 hover:bg-red-50" data-action="remove-bank">×</button></td>
                </tr>`;
            }
            function moneyTemplate(i) {
                return `<tr class="money-row">
                    <td><input type="text" name="mobile_money[${i}][provider]" class="input"></td>
                    <td><input type="text" name="mobile_money[${i}][number]" class="input"></td>
                    <td><input type="text" name="mobile_money[${i}][account_name]" class="input"></td>
                    <td><button type="button" class="ico-btn text-red-600 hover:bg-red-50" data-action="remove-money">×</button></td>
                </tr>`;
            }
            document.addEventListener('click', (e) => {
                const banksTable = document.getElementById('banks-table');
                const moneysTable = document.getElementById('moneys-table');
                if (e.target.closest('[data-action="add-bank"]')) {
                    const i = banksTable.querySelectorAll('.bank-row').length;
                    banksTable.querySelector('tbody').insertAdjacentHTML('beforeend', bankTemplate(i));
                }
                if (e.target.closest('[data-action="remove-bank"]')) {
                    e.target.closest('tr').remove();
                    reindex(banksTable, 'bank_accounts');
                }
                if (e.target.closest('[data-action="add-money"]')) {
                    const i = moneysTable.querySelectorAll('.money-row').length;
                    moneysTable.querySelector('tbody').insertAdjacentHTML('beforeend', moneyTemplate(i));
                }
                if (e.target.closest('[data-action="remove-money"]')) {
                    e.target.closest('tr').remove();
                    reindex(moneysTable, 'mobile_money');
                }
            });
        })();
    </script>
@endsection
