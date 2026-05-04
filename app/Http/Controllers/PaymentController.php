<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Brand;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Receipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    private const METHODS = [
        'cash'     => 'Cash',
        'nmb'      => 'NMB',
        'crdb'     => 'CRDB',
        'nbc'      => 'NBC',
        'mpesa'    => 'M-Pesa',
        'airtel'   => 'Airtel Money',
        'halopesa' => 'HaloPesa',
        'yas'      => 'Yas',
        'selcom'   => 'Selcom',
        'transfer' => 'Bank transfer',
        'cheque'   => 'Cheque',
    ];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $method  = $request->query('method');

        $payments = Payment::query()
            ->with(['invoice:id,number', 'client:id,name', 'brand:id,name,color'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                  ->orWhere('reference', 'like', "%{$q}%")
                  ->orWhereHas('invoice', fn ($i) => $i->where('number', 'like', "%{$q}%"))
                  ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($method, fn ($qb, $m) => $qb->where('method', $m))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'count'     => Payment::count(),
            'collected' => (float) Payment::sum('amount'),
            'today'     => (float) Payment::whereDate('payment_date', Carbon::today())->sum('amount'),
        ];

        return view('payments.index', [
            'payments' => $payments,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'methods'  => self::METHODS,
            'filters'  => compact('q', 'brandId', 'method'),
            'totals'   => $totals,
        ]);
    }

    public function create(Request $request): View
    {
        $invoiceId = $request->query('invoice_id');

        $payment = new Payment([
            'payment_date' => Carbon::today()->toDateString(),
            'method'       => 'cash',
            'amount'       => 0,
        ]);

        $invoice = $invoiceId ? Invoice::with('brand:id,name,color', 'client:id,name')->find($invoiceId) : null;
        if ($invoice) {
            $payment->invoice_id = $invoice->id;
            $payment->client_id  = $invoice->client_id;
            $payment->brand_id   = $invoice->brand_id;
            $payment->amount     = $invoice->balance;
        }

        $unpaidInvoices = Invoice::query()
            ->whereIn('status', ['draft','pending_approval','approved','sent','viewed','partial','overdue'])
            ->where('balance', '>', 0)
            ->with(['brand:id,name', 'client:id,name'])
            ->orderBy('due_date')
            ->get(['id','number','brand_id','client_id','grand_total','paid_total','balance']);

        return view('payments.form', [
            'payment'        => $payment,
            'invoice'        => $invoice,
            'unpaidInvoices' => $unpaidInvoices,
            'methods'        => self::METHODS,
        ]);
    }

    public function store(PaymentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $invoice = Invoice::lockForUpdate()->findOrFail($data['invoice_id']);

        $data['client_id']      = $invoice->client_id;
        $data['brand_id']       = $invoice->brand_id;
        $data['received_by_id'] = $request->user()?->id;
        $data['number']         = $this->nextPaymentNumber($invoice->brand_id);
        $data['status']         = 'confirmed';
        $data['source']         = 'staff';

        [$payment, $receipt, $taxInvoice] = DB::transaction(function () use ($data, $invoice, $request) {
            $payment = Payment::create($data);
            return $this->applyConfirmation($payment, $invoice, $request->user()?->id);
        });

        $msg = "Payment {$payment->number} recorded · receipt {$receipt->number} issued.";
        if ($taxInvoice) {
            $msg .= " · Tax invoice {$taxInvoice->number} auto-generated.";
        }

        return redirect()->route('payments.show', $payment)->with('success', $msg);
    }

    public function confirm(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->status !== 'pending_review') {
            return back()->with('error', 'Only pending_review payments can be confirmed.');
        }

        $invoice = Invoice::lockForUpdate()->findOrFail($payment->invoice_id);

        [$payment, $receipt, $taxInvoice] = DB::transaction(function () use ($payment, $invoice, $request) {
            return $this->applyConfirmation($payment, $invoice, $request->user()?->id);
        });

        $msg = "Payment {$payment->number} confirmed · receipt {$receipt->number} issued.";
        if ($taxInvoice) {
            $msg .= " · Tax invoice {$taxInvoice->number} auto-generated.";
        }
        return back()->with('success', $msg);
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->status !== 'pending_review') {
            return back()->with('error', 'Only pending_review payments can be rejected.');
        }
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:1000']]);

        $payment->forceFill([
            'status'           => 'rejected',
            'rejection_reason' => $data['rejection_reason'],
            'reviewed_by_id'   => $request->user()?->id,
            'reviewed_at'      => now(),
        ])->save();

        return back()->with('success', "Payment {$payment->number} rejected.");
    }

    /** Apply rollup + receipt + (proforma-only) tax-invoice promotion. */
    private function applyConfirmation(Payment $payment, Invoice $invoice, ?int $userId): array
    {
        $newPaid    = round((float) $invoice->paid_total + (float) $payment->amount, 2);
        $newBalance = max(0, round((float) $invoice->grand_total - $newPaid, 2));
        $fullyPaid  = $newBalance <= 0;

        $newStatus  = $fullyPaid
            ? 'paid'
            : ($invoice->status === 'overdue' ? 'partial' : ($newPaid > 0 ? 'partial' : $invoice->status));

        $invoice->update([
            'paid_total' => $newPaid,
            'balance'    => $newBalance,
            'status'     => $newStatus,
        ]);

        $receipt = Receipt::create([
            'number'       => $this->nextReceiptNumber($invoice->brand_id),
            'payment_id'   => $payment->id,
            'invoice_id'   => $invoice->id,
            'client_id'    => $invoice->client_id,
            'brand_id'     => $invoice->brand_id,
            'receipt_date' => $payment->payment_date,
            'amount'       => $payment->amount,
            'status'       => 'issued',
        ]);

        $payment->forceFill([
            'status'         => 'confirmed',
            'reviewed_by_id' => $userId,
            'reviewed_at'    => now(),
            'received_by_id' => $payment->received_by_id ?: $userId,
        ])->save();

        $taxInvoice = null;
        if ($fullyPaid && $invoice->invoice_type === 'proforma'
            && Invoice::where('source_proforma_id', $invoice->id)->doesntExist()) {
            $taxInvoice = $this->promoteProforma($invoice);
        }

        return [$payment, $receipt, $taxInvoice];
    }

    /**
     * Clone a fully-paid proforma into a tax invoice.
     * Items are copied verbatim; the tax invoice is born "paid" since the underlying
     * payment already settled the proforma — receipts stay attached to the proforma.
     */
    private function promoteProforma(Invoice $proforma): Invoice
    {
        $tax = Invoice::create([
            'number'               => $this->nextInvoiceNumber($proforma->brand_id, 'tax_invoice'),
            'invoice_type'         => 'tax_invoice',
            'brand_id'             => $proforma->brand_id,
            'client_id'            => $proforma->client_id,
            'quotation_id'         => $proforma->quotation_id,
            'source_proforma_id'   => $proforma->id,
            'allocation_type'      => $proforma->allocation_type,
            'allocatable_type'     => $proforma->allocatable_type,
            'allocatable_id'       => $proforma->allocatable_id,
            'invoice_date'         => Carbon::today()->toDateString(),
            'due_date'             => Carbon::today()->toDateString(),
            'currency'             => $proforma->currency,
            'subtotal'             => $proforma->subtotal,
            'discount_total'       => $proforma->discount_total,
            'tax_total'            => $proforma->tax_total,
            'grand_total'          => $proforma->grand_total,
            'paid_total'           => $proforma->grand_total,
            'balance'              => 0,
            'required_advance'     => 0,
            'terms'                => $proforma->terms,
            'notes'                => trim(($proforma->notes ? $proforma->notes . "\n\n" : '')
                                          . "Auto-issued from proforma {$proforma->number} (fully paid)."),
            'payment_instructions' => $proforma->payment_instructions,
            'status'               => 'paid',
            'sent_at'              => now(),
            'approved_at'          => now(),
        ]);

        foreach ($proforma->items as $i => $it) {
            $tax->items()->create([
                'service_id'  => $it->service_id,
                'name'        => $it->name,
                'description' => $it->description,
                'unit'        => $it->unit,
                'quantity'    => $it->quantity,
                'unit_price'  => $it->unit_price,
                'discount'    => $it->discount,
                'tax_rate'    => $it->tax_rate,
                'line_total'  => $it->line_total,
                'sort_order'  => $i,
            ]);
        }

        // Mark the proforma as converted so reports don't double-count revenue.
        $proforma->forceFill(['status' => 'converted'])->save();

        return $tax;
    }

    private function nextInvoiceNumber(int $brandId, string $type): string
    {
        $brand  = Brand::find($brandId);
        $prefix = $type === 'proforma'
            ? ($brand?->proforma_prefix ?: 'PI')
            : ($brand?->invoice_prefix ?: 'INV');
        $year   = date('Y');
        $count  = Invoice::where('brand_id', $brandId)
            ->where('invoice_type', $type)
            ->whereYear('created_at', $year)
            ->withTrashed()
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    public function proof(Payment $payment): \Symfony\Component\HttpFoundation\StreamedResponse|\Illuminate\Http\Response
    {
        if (! $payment->proof_path) abort(404);
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        if (! $disk->exists($payment->proof_path)) abort(404);
        return $disk->response($payment->proof_path);
    }

    public function show(Payment $payment): View
    {
        $payment->load(['invoice.brand:id,name,color', 'invoice.client:id,name', 'brand', 'client', 'receipt']);
        return view('payments.show', [
            'payment' => $payment,
            'methods' => self::METHODS,
        ]);
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        DB::transaction(function () use ($payment) {
            $invoice = Invoice::lockForUpdate()->find($payment->invoice_id);
            if ($invoice) {
                $newPaid    = max(0, round((float) $invoice->paid_total - (float) $payment->amount, 2));
                $newBalance = max(0, round((float) $invoice->grand_total - $newPaid, 2));
                $newStatus  = $newPaid <= 0
                    ? 'sent'
                    : ($newBalance <= 0 ? 'paid' : 'partial');
                $invoice->update([
                    'paid_total' => $newPaid,
                    'balance'    => $newBalance,
                    'status'     => $newStatus,
                ]);
            }

            if ($payment->receipt) {
                $payment->receipt->update(['status' => 'reversed']);
            }
            $payment->delete();
        });

        return redirect()
            ->route('payments.index')
            ->with('success', 'Payment voided · invoice balance restored.');
    }

    private function nextPaymentNumber(int $brandId): string
    {
        $brand  = Brand::find($brandId);
        $prefix = ($brand?->code ?: 'PAY') . '-PAY';
        $year   = date('Y');
        $count  = Payment::where('brand_id', $brandId)
            ->whereYear('created_at', $year)
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    private function nextReceiptNumber(int $brandId): string
    {
        $brand  = Brand::find($brandId);
        $prefix = $brand?->receipt_prefix ?: 'REC';
        $year   = date('Y');
        $count  = Receipt::where('brand_id', $brandId)
            ->whereYear('created_at', $year)
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
