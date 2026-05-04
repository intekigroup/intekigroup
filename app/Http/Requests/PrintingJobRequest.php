<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrintingJobRequest extends FormRequest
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
            'brand_id'              => ['required', 'exists:brands,id'],
            'client_id'             => ['required', 'exists:clients,id'],
            'service_id'            => ['nullable', 'exists:services,id'],
            'designer_id'           => ['nullable', 'exists:staff,id'],
            'production_staff_id'   => ['nullable', 'exists:staff,id'],
            'installer_id'          => ['nullable', 'exists:staff,id'],

            'title'                 => ['required', 'string', 'max:255'],
            'service_type'          => ['required', 'string', 'max:64'],
            'quantity'              => ['required', 'numeric', 'min:0'],
            'size'                  => ['nullable', 'string', 'max:64'],
            'material'              => ['nullable', 'string', 'max:120'],
            'deadline'              => ['nullable', 'date'],
            'priority'              => ['required', Rule::in(['normal','urgent','express'])],

            'fulfillment'             => ['required', Rule::in(['in_house','outsourced'])],
            'outsourced_supplier_id'  => ['nullable', 'required_if:fulfillment,outsourced', 'exists:suppliers,id'],
            'outsourced_cost'         => ['nullable', 'required_if:fulfillment,outsourced', 'numeric', 'min:0'],
            'outsourced_invoice_ref'  => ['nullable', 'string', 'max:120'],

            'design_required'       => ['nullable', 'boolean'],
            'installation_required' => ['nullable', 'boolean'],
            'delivery_required'     => ['nullable', 'boolean'],
            'location'              => ['nullable', 'string', 'max:255'],

            'material_cost'         => ['nullable', 'numeric', 'min:0'],
            'labour_cost'           => ['nullable', 'numeric', 'min:0'],
            'transport_cost'        => ['nullable', 'numeric', 'min:0'],
            'design_cost'           => ['nullable', 'numeric', 'min:0'],
            'installation_cost'     => ['nullable', 'numeric', 'min:0'],
            'other_cost'            => ['nullable', 'numeric', 'min:0'],
            'selling_price'         => ['nullable', 'numeric', 'min:0'],

            'notes'                 => ['nullable', 'string'],
            'status'                => ['required', Rule::in(['new_request','quotation_sent','awaiting_payment','design','awaiting_approval','approved','materials_reserved','in_production','ready_delivery','installation_scheduled','installed','awaiting_final_payment','closed','cancelled'])],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'design_required'       => $this->boolean('design_required'),
            'installation_required' => $this->boolean('installation_required'),
            'delivery_required'     => $this->boolean('delivery_required'),
        ]);
    }
}
