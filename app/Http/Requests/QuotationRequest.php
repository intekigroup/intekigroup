<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuotationRequest extends FormRequest
{
    use AuthorizesBrand;

    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->userMayWriteBrand((int) $this->input('brand_id'));
    }

    public function rules(): array
    {
        return [
            'brand_id'        => ['required', 'exists:brands,id'],
            'client_id'       => ['required', 'exists:clients,id'],
            'lead_id'         => ['nullable', 'exists:leads,id'],
            'quotation_date'  => ['required', 'date'],
            'valid_until'     => ['required', 'date', 'after_or_equal:quotation_date'],
            'currency'        => ['required', 'string', 'max:8'],
            'status'          => ['required', Rule::in(['draft','pending_approval','approved','sent','viewed','accepted','rejected','expired','converted','cancelled'])],
            'terms'           => ['nullable', 'string'],
            'notes'           => ['nullable', 'string'],

            'items'                 => ['required', 'array', 'min:1'],
            'items.*.service_id'    => ['nullable', 'exists:services,id'],
            'items.*.name'          => ['required', 'string', 'max:255'],
            'items.*.description'   => ['nullable', 'string'],
            'items.*.unit'          => ['nullable', 'string', 'max:24'],
            'items.*.quantity'      => ['required', 'numeric', 'min:0'],
            'items.*.unit_price'    => ['required', 'numeric', 'min:0'],
            'items.*.discount'      => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_rate'      => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
