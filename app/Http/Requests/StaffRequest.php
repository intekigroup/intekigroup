<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    use AuthorizesBrand;

    public function authorize(): bool
    {
        if (! $this->user()) return false;

        foreach ((array) $this->input('brand_ids', []) as $bid) {
            if (! $this->userMayWriteBrand((int) $bid)) return false;
        }
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'                 => ['nullable', 'exists:users,id'],
            'department_id'           => ['nullable', 'exists:departments,id'],
            'supervisor_id'           => ['nullable', 'exists:staff,id'],
            'full_name'               => ['required', 'string', 'max:255'],
            'gender'                  => ['nullable', Rule::in(['male','female','other'])],
            'date_of_birth'           => ['nullable', 'date'],
            'phone'                   => ['required', 'string', 'max:32'],
            'whatsapp'                => ['nullable', 'string', 'max:32'],
            'email'                   => ['nullable', 'email', 'max:255'],
            'address'                 => ['nullable', 'string'],
            'region'                  => ['nullable', 'string', 'max:120'],
            'emergency_contact_name'  => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
            'position'                => ['required', 'string', 'max:120'],
            'employment_type'         => ['required', Rule::in(['full_time','part_time','contract','freelancer','intern'])],
            'work_mode'               => ['required', Rule::in(['office','remote','hybrid','field'])],
            'joining_date'            => ['required', 'date'],
            'contract_start'          => ['nullable', 'date'],
            'contract_end'            => ['nullable', 'date', 'after_or_equal:contract_start'],
            'salary_type'             => ['required', Rule::in(['monthly','daily','hourly','commission','mixed'])],
            'basic_salary'            => ['nullable', 'numeric', 'min:0'],
            'daily_rate'              => ['nullable', 'numeric', 'min:0'],
            'hourly_rate'             => ['nullable', 'numeric', 'min:0'],
            'commission_eligible'     => ['nullable', 'boolean'],
            'overtime_eligible'       => ['nullable', 'boolean'],
            'payment_method'          => ['required', Rule::in(['bank','cash','mobile_money'])],
            'bank_name'               => ['nullable', 'string', 'max:120'],
            'bank_account'            => ['nullable', 'string', 'max:64'],
            'mobile_money_number'     => ['nullable', 'string', 'max:32'],
            'status'                  => ['required', Rule::in(['active','on_leave','suspended','resigned','terminated'])],
            'brand_ids'               => ['required', 'array', 'min:1'],
            'brand_ids.*'             => ['integer', 'exists:brands,id'],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'commission_eligible' => $this->boolean('commission_eligible'),
            'overtime_eligible'   => $this->boolean('overtime_eligible'),
        ]);
    }
}
