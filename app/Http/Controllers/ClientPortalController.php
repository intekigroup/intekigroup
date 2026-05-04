<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Receipt;
use App\Services\ClientPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ClientPortalController extends Controller
{
    public function landing(): View
    {
        return view('portal.landing');
    }

    public function enter(string $token, Request $request, ClientPortalService $svc): RedirectResponse
    {
        $tk = $svc->findValid($token);
        if (! $tk) {
            return redirect('/portal')->with('error', 'This link has expired or is invalid. Ask your account manager for a fresh link.');
        }
        $tk->forceFill(['last_used_at' => now()])->save();

        $request->session()->put('portal_client_id', $tk->client_id);
        $request->session()->put('portal_token_id',  $tk->id);

        return redirect('/portal/dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['portal_client_id', 'portal_token_id']);
        $request->session()->invalidate();
        return redirect('/portal')->with('success', 'You have signed out.');
    }

    public function dashboard(Request $request): View
    {
        $client = $request->attributes->get('portal_client');
        $invoices = Invoice::query()
            ->withoutGlobalScopes()
            ->where('client_id', $client->id)
            ->whereNotIn('status', ['cancelled','refunded','written_off'])
            ->with(['brand:id,name,color'])
            ->latest('invoice_date')
            ->limit(50)
            ->get(['id','number','brand_id','invoice_type','invoice_date','due_date','currency','grand_total','paid_total','balance','status']);

        $totals = [
            'open_count'  => $invoices->where('balance', '>', 0)->count(),
            'open_amount' => (float) $invoices->where('balance', '>', 0)->sum('balance'),
            'paid_total'  => (float) $invoices->sum('paid_total'),
            'overdue'     => (float) $invoices->where('status', 'overdue')->sum('balance'),
        ];

        return view('portal.dashboard', [
            'client'   => $client,
            'invoices' => $invoices,
            'totals'   => $totals,
        ]);
    }

    public function invoice(Request $request, Invoice $invoice): View
    {
        $client = $request->attributes->get('portal_client');
        if ($invoice->client_id !== $client->id) {
            abort(404);
        }
        $invoice->load(['brand', 'items.service:id,name', 'payments', 'receipts']);
        return view('portal.invoice', ['client' => $client, 'invoice' => $invoice]);
    }

    public function receipt(Request $request, Receipt $receipt, ReceiptController $rc): View
    {
        $client = $request->attributes->get('portal_client');
        if ($receipt->client_id !== $client->id) {
            abort(404);
        }
        return $rc->print($receipt);
    }

    public function submitProof(Request $request, Invoice $invoice): RedirectResponse
    {
        $client = $request->attributes->get('portal_client');
        if ($invoice->client_id !== $client->id) abort(404);
        if ((float) $invoice->balance <= 0)      return back()->with('error', 'This invoice is already settled.');

        $data = $request->validate([
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'method'       => ['required', \Illuminate\Validation\Rule::in([
                'cash','nmb','crdb','nbc','mpesa','airtel','halopesa','yas','selcom','transfer','cheque',
            ])],
            'reference'    => ['nullable', 'string', 'max:120'],
            'payment_date' => ['nullable', 'date'],
            'notes'        => ['nullable', 'string', 'max:1000'],
            'proof'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $proofPath = null;
        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')->store('payment-proofs', 'local');
        }

        $next = (int) (Payment::withoutGlobalScopes()->max('id') ?? 0) + 1;
        $brand = $invoice->brand;
        $prefix = ($brand?->code ?: 'PAY') . '-PAY';
        $year = date('Y');
        $count = Payment::withoutGlobalScopes()
            ->where('brand_id', $invoice->brand_id)
            ->whereYear('created_at', $year)
            ->count() + 1;

        $pmt = Payment::create([
            'number'       => $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT) . '-P',
            'invoice_id'   => $invoice->id,
            'client_id'    => $invoice->client_id,
            'brand_id'     => $invoice->brand_id,
            'payment_date' => Carbon::parse($data['payment_date'] ?? now())->toDateString(),
            'method'       => $data['method'],
            'reference'    => $data['reference'] ?? null,
            'amount'       => (float) $data['amount'],
            'proof_path'   => $proofPath,
            'notes'        => $data['notes'] ?? null,
            'source'       => 'portal',
            'status'       => 'pending_review',
        ]);

        // Notify users who can confirm payments (typically accountants).
        $notif = app(\App\Services\NotificationService::class);
        $perm  = \Spatie\Permission\Models\Permission::where('name', 'payment.create')->first();
        if ($perm) {
            foreach ($perm->users()->pluck('users.id') as $uid) {
                $notif->push($uid, 'payment.proof',
                    'Payment proof from ' . $client->name,
                    'TZS ' . number_format((float) $data['amount']) . ' for invoice ' . $invoice->number,
                    route('payments.show', $pmt),
                    $pmt,
                );
            }
        }

        return back()->with('success', 'Thank you — your proof has been submitted. Our team will confirm shortly.');
    }
}
