<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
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
            'client_id'    => ['required', 'exists:clients,id'],
            'manager_id'   => ['nullable', 'exists:users,id'],
            'name'         => ['required', 'string', 'max:255'],
            'project_type' => ['required', Rule::in(['software','website','mobile_app','branding','seo','social','ai_training','video','custom_design'])],
            'start_date'   => ['nullable', 'date'],
            'deadline'     => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget'       => ['nullable', 'numeric', 'min:0'],
            'description'  => ['nullable', 'string'],
            'status'       => ['required', Rule::in(['draft','requirements','proposal','approved','in_progress','client_review','revision','completed','delivered','closed','cancelled'])],
            'progress'     => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }
}
