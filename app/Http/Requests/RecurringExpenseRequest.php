<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use App\Models\RecurringExpense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecurringExpenseRequest extends FormRequest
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
            'brand_id'             => ['required', 'exists:brands,id'],
            'category_id'          => ['nullable', 'exists:expense_categories,id'],
            'name'                 => ['required', 'string', 'max:255'],
            'amount'               => ['required', 'numeric', 'min:0'],
            'frequency'            => ['required', Rule::in(array_keys(RecurringExpense::FREQUENCIES))],
            'start_date'           => ['required', 'date'],
            'end_date'             => ['nullable', 'date', 'after_or_equal:start_date'],
            'next_run_at'          => ['nullable', 'date'],
            'auto_create'          => ['nullable', 'boolean'],
            'auto_mark_paid'       => ['nullable', 'boolean'],
            'is_active'            => ['nullable', 'boolean'],
            'reminder_days_before' => ['nullable', 'integer', 'min:0', 'max:30'],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'auto_create'    => $this->boolean('auto_create'),
            'auto_mark_paid' => $this->boolean('auto_mark_paid'),
            'is_active'      => $this->boolean('is_active'),
        ]);
    }
}
