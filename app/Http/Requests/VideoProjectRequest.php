<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VideoProjectRequest extends FormRequest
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
            'title'            => ['required', 'string', 'max:255'],
            'project_type'     => ['required', Rule::in(['event','commercial','documentary','social_ad','product','corporate'])],
            'shoot_date'       => ['nullable', 'date'],
            'location'         => ['nullable', 'string', 'max:255'],
            'package'          => ['nullable', 'string', 'max:120'],
            'editing_deadline' => ['nullable', 'date'],
            'delivery_format'  => ['nullable', Rule::in(['mp4','fhd','4k','social_cuts'])],
            'crew_assigned'    => ['nullable', 'array'],
            'crew_assigned.*'  => ['string', 'max:120'],
            'equipment_needed' => ['nullable', 'array'],
            'equipment_needed.*' => ['string', 'max:120'],
            'status'           => ['required', Rule::in(['new_inquiry','quotation_sent','booked','pre_production','shooting_scheduled','shooting_completed','editing','client_review','revision','delivered','closed','cancelled'])],
        ];
    }

    public function prepareForValidation(): void
    {
        $crew = $this->input('crew_assigned_text', '');
        $equipment = $this->input('equipment_needed_text', '');

        $crewArr = is_string($crew) && $crew !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r?\n|,/', $crew))))
            : (is_array($this->input('crew_assigned')) ? $this->input('crew_assigned') : []);

        $equipArr = is_string($equipment) && $equipment !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r?\n|,/', $equipment))))
            : (is_array($this->input('equipment_needed')) ? $this->input('equipment_needed') : []);

        $this->merge([
            'crew_assigned'    => $crewArr,
            'equipment_needed' => $equipArr,
        ]);
    }
}
