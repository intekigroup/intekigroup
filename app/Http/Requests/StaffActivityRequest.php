<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffActivityRequest extends FormRequest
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
            'staff_id'        => ['nullable', 'exists:staff,id'],
            'brand_id'        => ['required', 'exists:brands,id'],
            'activity_date'   => ['required', 'date'],
            'activity_type'   => ['required', Rule::in(['design','development','printing_production','installation','invitepro_op','subscription_support','video_production','finance','hr_admin','meeting','training','delivery','research','maintenance','other'])],
            'work_location'   => ['required', Rule::in(['office','remote','hybrid','field'])],
            'start_time'      => ['nullable', 'date_format:H:i'],
            'end_time'        => ['nullable', 'date_format:H:i', 'after_or_equal:start_time'],
            'hours_logged'    => ['nullable', 'numeric', 'min:0', 'max:24'],
            'summary'         => ['required', 'string'],
            'output'          => ['nullable', 'string'],
            'challenges'      => ['nullable', 'string'],
            'next_action'     => ['nullable', 'string'],
            'support_needed'  => ['nullable', 'boolean'],
            'status'          => ['required', Rule::in(['draft','submitted'])],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge(['support_needed' => $this->boolean('support_needed')]);
    }
}
