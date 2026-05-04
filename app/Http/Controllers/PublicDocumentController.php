<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Receipt;
use App\Scopes\BrandScope;
use Illuminate\View\View;

class PublicDocumentController extends Controller
{
    public function invoice(string $token): View
    {
        $invoice = Invoice::withoutGlobalScope(BrandScope::class)
            ->with(['brand', 'client'])
            ->where('public_token', $token)
            ->firstOrFail();

        return view('public.invoice', ['invoice' => $invoice]);
    }

    public function receipt(string $token): View
    {
        $receipt = Receipt::withoutGlobalScope(BrandScope::class)
            ->with(['brand', 'client', 'invoice', 'payment'])
            ->where('public_token', $token)
            ->firstOrFail();

        return view('public.receipt', ['receipt' => $receipt]);
    }
}
