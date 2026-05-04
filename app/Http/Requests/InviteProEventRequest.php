<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteProEventRequest extends FormRequest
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
            'brand_id'         => ['required', 'exists:brands,id'],
            'client_id'        => ['required', 'exists:clients,id'],
            'package_id'       => ['nullable', 'exists:invitepro_packages,id'],
            'operator_id'      => ['nullable', 'exists:users,id'],
            'name'             => ['required', 'string', 'max:255'],
            'event_type'       => ['required', Rule::in(['wedding','sendoff','kitchen_party','birthday','corporate','contribution'])],
            'event_date'       => ['required', 'date'],
            'venue_name'       => ['required', 'string', 'max:255'],
            'region'           => ['nullable', 'string', 'max:120'],
            'venue_address'    => ['nullable', 'string'],
            'map_url'          => ['nullable', 'url', 'max:500'],
            'latitude'         => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'        => ['nullable', 'numeric', 'between:-180,180'],
            'estimated_guests' => ['nullable', 'integer', 'min:0'],
            'channels'         => ['nullable', 'array'],
            'channels.*'       => ['string', Rule::in(['whatsapp','sms','email'])],
            'status'           => ['required', Rule::in(['draft','package_selected','awaiting_payment','ready','sending','in_progress','completed','cancelled'])],
        ];
    }
}
