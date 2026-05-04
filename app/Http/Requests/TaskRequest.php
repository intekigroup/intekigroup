<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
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
            'brand_id'          => ['nullable', 'exists:brands,id'],
            'client_id'         => ['nullable', 'exists:clients,id'],
            'assigned_to_id'    => ['nullable', 'exists:users,id'],
            'title'             => ['required', 'string', 'max:255'],
            'description'       => ['nullable', 'string'],
            'priority'          => ['required', Rule::in(['low','normal','high','urgent'])],
            'start_date'        => ['nullable', 'date'],
            'due_date'          => ['nullable', 'date', 'after_or_equal:start_date'],
            'status'            => ['required', Rule::in(['todo','in_progress','waiting_client','waiting_approval','completed','cancelled'])],
            'checklist'         => ['nullable', 'array'],
            'checklist.*.label' => ['nullable', 'string', 'max:255'],
            'checklist.*.done'  => ['nullable', 'boolean'],
            'related_type'      => ['nullable', 'string', 'max:255'],
            'related_id'        => ['nullable', 'integer'],
        ];
    }

    public function prepareForValidation(): void
    {
        // Strip blank checklist rows and normalise booleans before validation.
        $list = collect($this->input('checklist', []))
            ->filter(fn ($r) => filled($r['label'] ?? null))
            ->map(fn ($r) => ['label' => $r['label'], 'done' => filter_var($r['done'] ?? false, FILTER_VALIDATE_BOOLEAN)])
            ->values()
            ->all();

        $this->merge(['checklist' => $list]);
    }
}
