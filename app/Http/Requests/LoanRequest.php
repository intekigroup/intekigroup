<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use App\Models\Loan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoanRequest extends FormRequest
{
    use AuthorizesBrand;

    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->userMayWriteBrand($this->input('brand_id') !== null ? (int) $this->input('brand_id') : null);
    }

    public function rules(): array
    {
        return [
            'brand_id'             => ['nullable', 'exists:brands,id'],
            'lender_supplier_id'   => ['nullable', 'exists:suppliers,id'],
            'lender_name'          => ['required', 'string', 'max:255'],
            'purpose'              => ['nullable', 'string', 'max:255'],
            'principal'            => ['required', 'numeric', 'min:0.01'],
            'currency'             => ['required', 'string', 'max:8'],
            'interest_rate'        => ['required', 'numeric', 'min:0', 'max:100'],
            'interest_method'      => ['required', Rule::in(array_keys(Loan::METHODS))],
            'tenor_months'         => ['required', 'integer', 'min:1', 'max:360'],
            'start_date'           => ['required', 'date'],
            'first_repayment_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes'                => ['nullable', 'string'],
        ];
    }
}
