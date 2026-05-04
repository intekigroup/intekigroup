<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeadRequest extends FormRequest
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
            'client_id'        => ['nullable', 'exists:clients,id'],
            'service_id'       => ['nullable', 'exists:services,id'],
            'assigned_user_id' => ['nullable', 'exists:users,id'],
            'name'             => ['required', 'string', 'max:255'],
            'phone'            => ['required', 'string', 'max:32'],
            'whatsapp'         => ['nullable', 'string', 'max:32'],
            'email'            => ['nullable', 'email', 'max:255'],
            'source'           => ['nullable', Rule::in(['referral','instagram','whatsapp','sms','website','walkin','call','facebook'])],
            'estimated_budget' => ['nullable', 'numeric', 'min:0'],
            'priority'         => ['required', Rule::in(['low','normal','high','urgent'])],
            'status'           => ['required', Rule::in(['new','contacted','requirements','quotation_needed','quotation_sent','negotiation','won','lost','dormant','converted'])],
            'next_followup_at' => ['nullable', 'date'],
            'notes'            => ['nullable', 'string'],
            'lost_reason'      => ['nullable', 'string'],
        ];
    }
}
