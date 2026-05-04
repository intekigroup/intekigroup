<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InviteProPackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name'                 => ['required', 'string', 'max:255'],
            'description'          => ['nullable', 'string'],
            'guest_limit'          => ['required', 'integer', 'min:0'],
            'whatsapp_included'    => ['required', 'integer', 'min:0'],
            'sms_included'         => ['required', 'integer', 'min:0'],
            'card_design_included' => ['nullable', 'boolean'],
            'qr_scanning'          => ['nullable', 'boolean'],
            'phone_followup'       => ['nullable', 'boolean'],
            'map_sharing'          => ['nullable', 'boolean'],
            'price'                => ['required', 'numeric', 'min:0'],
            'extra_guest_price'    => ['required', 'numeric', 'min:0'],
            'is_active'            => ['nullable', 'boolean'],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'card_design_included' => $this->boolean('card_design_included'),
            'qr_scanning'          => $this->boolean('qr_scanning'),
            'phone_followup'       => $this->boolean('phone_followup'),
            'map_sharing'          => $this->boolean('map_sharing'),
            'is_active'            => $this->boolean('is_active'),
        ]);
    }
}
