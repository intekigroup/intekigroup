<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayrollRunRequest extends FormRequest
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
            'period_month'  => ['required', 'date'],
            'payment_date'  => ['nullable', 'date'],
            'brand_id'      => ['nullable', 'exists:brands,id'],
            'status'        => ['required', Rule::in(['draft','pending_approval','approved','partial','paid','rejected','locked','cancelled'])],
        ];
    }
}
