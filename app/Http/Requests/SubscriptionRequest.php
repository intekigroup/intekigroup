<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubscriptionRequest extends FormRequest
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
            'service_id'       => ['nullable', 'exists:services,id'],
            'product'          => ['required', Rule::in(['softshop','microfin'])],
            'package'          => ['required', 'string', 'max:120'],
            'billing_cycle'    => ['required', Rule::in(['monthly','quarterly','annual'])],
            'start_date'       => ['required', 'date'],
            'expiry_date'      => ['required', 'date', 'after_or_equal:start_date'],
            'setup_fee'        => ['nullable', 'numeric', 'min:0'],
            'subscription_fee' => ['required', 'numeric', 'min:0'],
            'users_allowed'    => ['required', 'integer', 'min:1'],
            'branches_allowed' => ['required', 'integer', 'min:1'],
            'support_level'    => ['required', Rule::in(['basic','standard','premium'])],
            'status'           => ['required', Rule::in(['draft','trial','active','due_soon','overdue','suspended','cancelled','expired'])],
        ];
    }
}
