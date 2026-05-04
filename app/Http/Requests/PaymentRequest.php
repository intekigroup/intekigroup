<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesBrand;
use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PaymentRequest extends FormRequest
{
    use AuthorizesBrand;

    public function authorize(): bool
    {
        if (! $this->user()) return false;

        $invoice = Invoice::withoutGlobalScopes()->find($this->input('invoice_id'));
        if (! $invoice) return true;

        return $this->userMayWriteBrand($invoice->brand_id !== null ? (int) $invoice->brand_id : null);
    }

    public function rules(): array
    {
        return [
            'invoice_id'   => ['required', 'exists:invoices,id'],
            'payment_date' => ['required', 'date'],
            'method'       => ['required', Rule::in(['cash','nmb','crdb','nbc','mpesa','airtel','halopesa','yas','selcom','transfer','cheque'])],
            'reference'    => ['nullable', 'string', 'max:120'],
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'notes'        => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $invoice = Invoice::find($this->input('invoice_id'));
            if (! $invoice) return;

            $amount = (float) $this->input('amount', 0);
            $balance = (float) $invoice->balance;

            // Allow exact match at boundaries; reject overpayment
            if (round($amount, 2) > round($balance + 0.01, 2)) {
                $v->errors()->add('amount', sprintf(
                    'Amount %s exceeds outstanding balance %s on invoice %s.',
                    number_format($amount, 2),
                    number_format($balance, 2),
                    $invoice->number,
                ));
            }
        });
    }
}
