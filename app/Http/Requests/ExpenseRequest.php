<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ExpenseRequest extends FormRequest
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
            'brand_id'      => ['required', 'exists:brands,id'],
            'category_id'   => ['nullable', 'exists:expense_categories,id'],
            'supplier_id'   => ['nullable', 'exists:suppliers,id'],
            'staff_id'      => ['nullable', 'exists:staff,id'],
            'expense_type'  => ['required', Rule::in(['general','project','printing_job','invitepro_event','subscription','video_project','staff','supplier_bill','recurring'])],
            'event_id'      => ['nullable', 'required_if:expense_type,invitepro_event', 'exists:invitepro_events,id'],
            'expense_date'  => ['required', 'date'],
            'description'   => ['required', 'string', 'max:255'],
            'amount'        => ['required', 'numeric', 'min:0.01'],
            'tax_included'  => ['nullable', 'boolean'],
            'tax_amount'    => ['nullable', 'numeric', 'min:0'],
            'currency'      => ['required', 'string', 'max:8'],
            'status'        => ['required', Rule::in(['draft','pending_approval','approved','partial','paid','rejected','cancelled','reversed'])],
            'notes'         => ['nullable', 'string'],

            'allocations'              => ['nullable', 'array'],
            'allocations.*.brand_id'   => ['required_with:allocations', 'exists:brands,id'],
            'allocations.*.amount'     => ['required_with:allocations', 'numeric', 'min:0'],
            'allocations.*.notes'      => ['nullable', 'string'],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'tax_included' => $this->boolean('tax_included'),
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $allocations = $this->input('allocations', []);
            if (empty($allocations)) return;

            $sum = 0.0;
            foreach ($allocations as $a) {
                $sum += (float) ($a['amount'] ?? 0);
            }
            $amount = (float) $this->input('amount', 0);

            if (round($sum, 2) > round($amount, 2) + 0.01) {
                $v->errors()->add('allocations', sprintf(
                    'Allocations total %s exceeds expense amount %s.',
                    number_format($sum, 2),
                    number_format($amount, 2),
                ));
            }
        });
    }
}
