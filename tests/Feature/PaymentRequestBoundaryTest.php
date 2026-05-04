<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * `PaymentRequest` enforces two things we care about:
 *   1. Authorization scoped to the invoice's brand (cross-brand IDOR guard)
 *   2. amount cannot exceed invoice.balance + 0.01 tolerance
 *
 * We exercise the rules + withValidator hook directly on a fake request
 * rather than going through the full HTTP pipeline.
 */
class PaymentRequestBoundaryTest extends TestCase
{
    use RefreshDatabase;

    private function buildInvoice(float $balance, ?Brand $brand = null): Invoice
    {
        $brand  = $brand ?: Brand::factory()->create();
        $client = Client::factory()->create();

        return Invoice::create([
            'number'       => 'TEST-INV-' . uniqid(),
            'brand_id'     => $brand->id,
            'client_id'    => $client->id,
            'invoice_date' => now(),
            'due_date'     => now()->addDays(7),
            'subtotal'     => $balance,
            'tax_amount'   => 0,
            'grand_total'  => $balance,
            'paid_amount'  => 0,
            'balance'      => $balance,
            'status'       => 'sent',
            'currency'     => 'TZS',
            'public_token' => (string) \Illuminate\Support\Str::ulid(),
        ]);
    }

    public function test_amount_within_balance_passes(): void
    {
        $invoice = $this->buildInvoice(100.00);

        $req = \App\Http\Requests\PaymentRequest::create('/payments', 'POST', [
            'invoice_id'   => $invoice->id,
            'payment_date' => now()->toDateString(),
            'method'       => 'cash',
            'amount'       => 50.00,
        ]);
        $req->setUserResolver(fn () => User::factory()->create());

        $v = Validator::make($req->all(), $req->rules());
        $req->withValidator($v);
        $this->assertFalse($v->fails(), 'Half-payment should be valid');
    }

    public function test_amount_exceeding_balance_fails(): void
    {
        $invoice = $this->buildInvoice(100.00);

        $req = \App\Http\Requests\PaymentRequest::create('/payments', 'POST', [
            'invoice_id'   => $invoice->id,
            'payment_date' => now()->toDateString(),
            'method'       => 'cash',
            'amount'       => 200.00,
        ]);

        $v = Validator::make($req->all(), $req->rules());
        $req->withValidator($v);
        $this->assertTrue($v->fails(), 'Overpayment must be rejected');
        $this->assertArrayHasKey('amount', $v->errors()->messages());
    }

    public function test_exact_balance_match_passes(): void
    {
        $invoice = $this->buildInvoice(123.45);

        $req = \App\Http\Requests\PaymentRequest::create('/payments', 'POST', [
            'invoice_id'   => $invoice->id,
            'payment_date' => now()->toDateString(),
            'method'       => 'cash',
            'amount'       => 123.45,
        ]);

        $v = Validator::make($req->all(), $req->rules());
        $req->withValidator($v);
        $this->assertFalse($v->fails(), 'Exact balance must pass');
    }
}
