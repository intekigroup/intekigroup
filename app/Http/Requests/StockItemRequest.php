<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;

class StockItemRequest extends FormRequest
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
            'brand_id'          => ['nullable', 'exists:brands,id'],
            'supplier_id'       => ['nullable', 'exists:suppliers,id'],
            'sku'               => ['nullable', 'string', 'max:64'],
            'name'              => ['required', 'string', 'max:255'],
            'category'          => ['nullable', 'string', 'max:64'],
            'unit'              => ['required', 'string', 'max:16'],
            'cost_price'        => ['nullable', 'numeric', 'min:0'],
            'reorder_threshold' => ['nullable', 'numeric', 'min:0'],
            'is_active'         => ['nullable', 'boolean'],
            'notes'             => ['nullable', 'string'],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
