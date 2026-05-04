@extends('layouts.app')

@section('title', $staff->exists ? 'Edit staff' : 'New staff')

@section('content')
    @php
        $isEdit = $staff->exists;
        $action = $isEdit ? route('hrm.staff.update', $staff) : route('hrm.staff.store');
        $selected = old('brand_ids', $selectedBrands ?? []);
    @endphp

    <div class="flex items-center gap-3 mb-5">
        <a href="{{ url()->previous() }}" class="ico-btn" aria-label="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div>
            <h1 class="text-xl sm:text-2xl">{{ $isEdit ? 'Edit staff' : 'New staff' }}</h1>
            <p class="text-sm text-slate-500">{{ $isEdit ? $staff->staff_code : 'A staff code will be generated on save.' }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $action }}" class="space-y-5">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Identity</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Full name *</label>
                    <input type="text" name="full_name" value="{{ old('full_name', $staff->full_name) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Linked user account</label>
                    <select name="user_id" class="select">
                        <option value="">— No login —</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected(old('user_id', $staff->user_id) == $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Department</label>
                    <select name="department_id" class="select">
                        <option value="">—</option>
                        @foreach ($departments as $d)
                            <option value="{{ $d->id }}" @selected(old('department_id', $staff->department_id) == $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Supervisor</label>
                    <select name="supervisor_id" class="select">
                        <option value="">—</option>
                        @foreach ($supervisors as $sup)
                            @continue($staff->exists && $sup->id === $staff->id)
                            <option value="{{ $sup->id }}" @selected(old('supervisor_id', $staff->supervisor_id) == $sup->id)>{{ $sup->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Position *</label>
                    <input type="text" name="position" value="{{ old('position', $staff->position) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Gender</label>
                    <select name="gender" class="select">
                        @foreach ([null => '—', 'male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('gender', $staff->gender) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Date of birth</label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', optional($staff->date_of_birth)->format('Y-m-d') ?: $staff->date_of_birth) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Contact</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Phone *</label>
                    <input type="text" name="phone" value="{{ old('phone', $staff->phone) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">WhatsApp</label>
                    <input type="text" name="whatsapp" value="{{ old('whatsapp', $staff->whatsapp) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Email</label>
                    <input type="email" name="email" value="{{ old('email', $staff->email) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Region</label>
                    <input type="text" name="region" value="{{ old('region', $staff->region) }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm text-slate-600">Address</label>
                    <textarea name="address" class="input textarea" rows="2">{{ old('address', $staff->address) }}</textarea>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Emergency contact</label>
                    <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $staff->emergency_contact_name) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Emergency phone</label>
                    <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $staff->emergency_contact_phone) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Employment</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Type *</label>
                    <select name="employment_type" class="select" required>
                        @foreach (['full_time','part_time','contract','freelancer','intern'] as $t)
                            <option value="{{ $t }}" @selected(old('employment_type', $staff->employment_type ?: 'full_time') === $t)>{{ ucwords(str_replace('_', ' ', $t)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Work mode *</label>
                    <select name="work_mode" class="select" required>
                        @foreach (['office','remote','hybrid','field'] as $m)
                            <option value="{{ $m }}" @selected(old('work_mode', $staff->work_mode ?: 'office') === $m)>{{ ucfirst($m) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Status *</label>
                    <select name="status" class="select" required>
                        @foreach (['active','on_leave','suspended','resigned','terminated'] as $s)
                            <option value="{{ $s }}" @selected(old('status', $staff->status ?: 'active') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Joining date *</label>
                    <input type="date" name="joining_date" value="{{ old('joining_date', optional($staff->joining_date)->format('Y-m-d') ?: $staff->joining_date) }}" class="input" required>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Contract start</label>
                    <input type="date" name="contract_start" value="{{ old('contract_start', optional($staff->contract_start)->format('Y-m-d') ?: $staff->contract_start) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Contract end</label>
                    <input type="date" name="contract_end" value="{{ old('contract_end', optional($staff->contract_end)->format('Y-m-d') ?: $staff->contract_end) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-4">
            <h2 class="text-base font-semibold">Compensation</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Salary type *</label>
                    <select name="salary_type" class="select" required>
                        @foreach (['monthly','daily','hourly','commission','mixed'] as $t)
                            <option value="{{ $t }}" @selected(old('salary_type', $staff->salary_type ?: 'monthly') === $t)>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Basic salary</label>
                    <input type="number" min="0" step="0.01" name="basic_salary" value="{{ old('basic_salary', $staff->basic_salary ?? 0) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Daily rate</label>
                    <input type="number" min="0" step="0.01" name="daily_rate" value="{{ old('daily_rate', $staff->daily_rate ?? 0) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Hourly rate</label>
                    <input type="number" min="0" step="0.01" name="hourly_rate" value="{{ old('hourly_rate', $staff->hourly_rate ?? 0) }}" class="input">
                </div>
                <div class="flex items-center gap-4 sm:col-span-2 pt-6">
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="commission_eligible" value="0">
                        <input type="checkbox" name="commission_eligible" value="1" @checked(old('commission_eligible', $staff->commission_eligible))>
                        <span class="text-sm text-slate-700">Commission eligible</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="overtime_eligible" value="0">
                        <input type="checkbox" name="overtime_eligible" value="1" @checked(old('overtime_eligible', $staff->overtime_eligible))>
                        <span class="text-sm text-slate-700">Overtime eligible</span>
                    </label>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Payment method *</label>
                    <select name="payment_method" class="select" required>
                        @foreach (['bank','cash','mobile_money'] as $m)
                            <option value="{{ $m }}" @selected(old('payment_method', $staff->payment_method ?: 'bank') === $m)>{{ ucwords(str_replace('_', ' ', $m)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm text-slate-600">Bank name</label>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $staff->bank_name) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Bank account</label>
                    <input type="text" name="bank_account" value="{{ old('bank_account', $staff->bank_account) }}" class="input">
                </div>
                <div>
                    <label class="text-sm text-slate-600">Mobile money</label>
                    <input type="text" name="mobile_money_number" value="{{ old('mobile_money_number', $staff->mobile_money_number) }}" class="input">
                </div>
            </div>
        </div>

        <div class="card card-pad space-y-3">
            <h2 class="text-base font-semibold">Brands *</h2>
            <p class="text-xs text-slate-500">Select every brand this staff member works for. At least one required.</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @foreach ($brands as $b)
                    <label class="flex items-center gap-2 px-3 py-2 rounded-lg border border-surface-border cursor-pointer hover:bg-slate-50">
                        <input type="checkbox" name="brand_ids[]" value="{{ $b->id }}" @checked(in_array($b->id, $selected))>
                        <span class="w-2.5 h-2.5 rounded-full" style="background-color:{{ $b->color }}"></span>
                        <span class="text-sm">{{ $b->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('hrm.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create staff' }}</button>
        </div>
    </form>
@endsection
