<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use App\Models\AutomationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AutomationRuleRequest extends FormRequest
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
            'brand_id'             => ['nullable', 'exists:brands,id'],
            'name'                 => ['required', 'string', 'max:255'],
            'description'          => ['nullable', 'string'],
            'trigger'              => ['required', Rule::in(array_keys(AutomationRule::TRIGGERS))],
            'trigger_config.days'  => ['nullable', 'integer', 'min:1', 'max:365'],
            'action'               => ['required', Rule::in(array_keys(AutomationRule::ACTIONS))],
            'action_config.channel'        => ['nullable', Rule::in(['whatsapp','sms','email','call','internal'])],
            'action_config.message_type'   => ['nullable', Rule::in(['marketing','sales','operational','reminder','support','internal','announcement'])],
            'action_config.subject'        => ['nullable', 'string', 'max:255'],
            'action_config.body'           => ['nullable', 'string'],
            'action_config.title'          => ['nullable', 'string', 'max:255'],
            'action_config.description'    => ['nullable', 'string'],
            'action_config.priority'       => ['nullable', Rule::in(['low','normal','high','urgent'])],
            'action_config.due_in_days'    => ['nullable', 'integer', 'min:0', 'max:60'],
            'action_config.assigned_to_id' => ['nullable', 'exists:users,id'],
            'action_config.status'         => ['nullable', 'string', 'max:32'],
            'is_active'            => ['nullable', 'boolean'],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
