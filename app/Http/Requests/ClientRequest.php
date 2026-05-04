<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    use AuthorizesBrand;

    public function authorize(): bool
    {
        if (! $this->user()) return false;

        foreach ((array) $this->input('brand_ids', []) as $bid) {
            if (! $this->userMayWriteBrand((int) $bid)) return false;
        }
        return true;
    }

    public function rules(): array
    {
        $clientId = $this->route('client')?->id;

        return [
            'client_type'  => ['required', Rule::in(['individual','company','ngo','school','hospital','lodge','government','event'])],
            'name'         => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone'        => ['required', 'string', 'max:32'],
            'whatsapp'     => ['nullable', 'string', 'max:32'],
            'email'        => ['nullable', 'email', 'max:255'],
            'tin'          => ['nullable', 'string', 'max:32'],
            'vrn'          => ['nullable', 'string', 'max:32'],
            'region'       => ['nullable', 'string', 'max:120'],
            'address'      => ['nullable', 'string'],
            'source'       => ['nullable', Rule::in(['referral','instagram','whatsapp','website','walkin','call','facebook'])],
            'assigned_user_id' => ['nullable', 'exists:users,id'],
            'notes'        => ['nullable', 'string'],
            'brand_ids'    => ['required', 'array', 'min:1'],
            'brand_ids.*'  => ['integer', 'exists:brands,id'],
            'allow_whatsapp_marketing' => ['nullable', 'boolean'],
            'allow_sms_marketing'      => ['nullable', 'boolean'],
            'allow_email_marketing'    => ['nullable', 'boolean'],
            'do_not_contact'           => ['nullable', 'boolean'],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'allow_whatsapp_marketing' => $this->boolean('allow_whatsapp_marketing'),
            'allow_sms_marketing'      => $this->boolean('allow_sms_marketing'),
            'allow_email_marketing'    => $this->boolean('allow_email_marketing'),
            'do_not_contact'           => $this->boolean('do_not_contact'),
        ]);
    }
}
