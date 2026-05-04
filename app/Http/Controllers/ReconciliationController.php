<?php

namespace App\Http\Controllers;

use App\Models\BankStatementLine;
use App\Models\Brand;
use App\Models\Payment;
use App\Services\ReconciliationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReconciliationController extends Controller
{
    public function index(Request $request, ReconciliationService $svc): View
    {
        $brandId = $request->query('brand_id');
        $status  = $request->query('status', 'unmatched');

        $lines = BankStatementLine::query()
            ->with(['brand:id,name,color', 'matchedPayment:id,number,amount'])
            ->when($brandId, fn ($q, $b) => $q->where('brand_id', $b))
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->latest('statement_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $suggestions = [];
        foreach ($lines as $line) {
            if ($line->status === 'unmatched' && $line->direction === 'in') {
                $suggestions[$line->id] = $svc->suggestMatches($line);
            }
        }

        $kpis = [
            'unmatched' => BankStatementLine::where('status', 'unmatched')->count(),
            'matched'   => BankStatementLine::where('status', 'matched')->count(),
            'ignored'   => BankStatementLine::where('status', 'ignored')->count(),
            'unrecon_payments' => Payment::whereNull('reconciled_at')->count(),
        ];

        return view('reconciliation.index', [
            'lines'       => $lines,
            'suggestions' => $suggestions,
            'kpis'        => $kpis,
            'brands'      => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'     => compact('brandId', 'status'),
        ]);
    }

    public function upload(Request $request, ReconciliationService $svc): RedirectResponse
    {
        $request->validate([
            'csv'      => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'brand_id' => ['nullable', 'exists:brands,id'],
        ]);

        $contents = file_get_contents($request->file('csv')->getRealPath());
        $result   = $svc->importCsv($contents, $request->input('brand_id') ?: null, $request->user()?->id);

        $msg = "Imported {$result['imported']} new line(s) · skipped {$result['skipped']} (duplicates or zero-amount).";
        if (! empty($result['errors'])) {
            $msg .= ' Errors: ' . implode('; ', array_slice($result['errors'], 0, 3));
        }

        return redirect()->route('reconciliation.index')->with('success', $msg);
    }

    public function confirm(Request $request, BankStatementLine $line, ReconciliationService $svc): RedirectResponse
    {
        $data = $request->validate([
            'payment_id' => ['required', 'exists:payments,id'],
        ]);

        $payment = Payment::findOrFail($data['payment_id']);
        $svc->confirmMatch($line, $payment, $request->user()?->id);

        return back()->with('success', "Matched line #{$line->id} → payment {$payment->number}.");
    }

    public function unmatch(BankStatementLine $line, ReconciliationService $svc): RedirectResponse
    {
        $svc->unmatch($line);
        return back()->with('success', "Line #{$line->id} returned to unmatched.");
    }

    public function ignore(BankStatementLine $line): RedirectResponse
    {
        $line->forceFill(['status' => 'ignored'])->save();
        return back()->with('success', "Line #{$line->id} ignored.");
    }
}
