<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommunicationRequest extends FormRequest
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
            'brand_id'     => ['required', 'exists:brands,id'],
            'client_id'    => ['nullable', 'exists:clients,id'],
            'channel'      => ['required', Rule::in(['whatsapp','sms','email','call','internal'])],
            'direction'    => ['required', Rule::in(['out','in'])],
            'recipient'    => ['nullable', 'string', 'max:255'],
            'template'     => ['nullable', 'string', 'max:255'],
            'subject'      => ['nullable', 'string', 'max:255'],
            'body'         => ['required', 'string'],
            'message_type' => ['required', Rule::in(['marketing','sales','operational','reminder','support','internal','announcement'])],
            'status'       => ['nullable', Rule::in(['queued','sent','delivered','read','failed','replied'])],
            'cost'         => ['nullable', 'numeric', 'min:0'],
            'sent_at'      => ['nullable', 'date'],
            'related_type' => ['nullable', 'string', 'max:255'],
            'related_id'   => ['nullable', 'integer'],
        ];
    }
}
