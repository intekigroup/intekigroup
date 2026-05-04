<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvoiceRequest extends FormRequest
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
            'invoice_type'         => ['required', Rule::in(['proforma','invoice','tax_invoice'])],
            'brand_id'             => ['required', 'exists:brands,id'],
            'client_id'            => ['required', 'exists:clients,id'],
            'quotation_id'         => ['nullable', 'exists:quotations,id'],
            'invoice_date'         => ['required', 'date'],
            'due_date'             => ['required', 'date', 'after_or_equal:invoice_date'],
            'currency'             => ['required', 'string', 'max:8'],
            'status'               => ['required', Rule::in(['draft','pending_approval','approved','sent','viewed','partial','paid','overdue','cancelled','refunded','written_off'])],
            'allocation_type'      => ['required', Rule::in(['general','project','printing_job','invitepro_event','subscription','video_project'])],
            'event_id'             => ['nullable', 'required_if:allocation_type,invitepro_event', 'exists:invitepro_events,id'],
            'required_advance'     => ['nullable', 'numeric', 'min:0'],
            'terms'                => ['nullable', 'string'],
            'notes'                => ['nullable', 'string'],
            'payment_instructions' => ['nullable', 'string'],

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
