<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoanRequest;
use App\Models\Brand;
use App\Models\Loan;
use App\Models\Supplier;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $brandId = $request->query('brand_id');
        $status  = $request->query('status');

        $loans = Loan::query()
            ->with(['brand:id,name,color', 'lenderSupplier:id,name'])
            ->when($brandId, fn ($q, $b) => $q->where('brand_id', $b))
            ->when($status,  fn ($q, $s) => $q->where('status', $s))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $kpis = [
            'active'        => Loan::where('status', 'active')->count(),
            'outstanding'   => (float) Loan::where('status', 'active')->sum('balance'),
            'due_30d'       => (float) \App\Models\LoanSchedule::query()
                                ->whereIn('status', ['pending','partial','overdue'])
                                ->whereBetween('due_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
                                ->sum(\DB::raw('total_due - paid_amount')),
            'overdue'       => \App\Models\LoanSchedule::whereIn('status', ['pending','partial','overdue'])
                                ->whereDate('due_date', '<', now())->count(),
        ];

        return view('loans.index', [
            'loans'    => $loans,
            'kpis'     => $kpis,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'statuses' => Loan::STATUSES,
            'filters'  => compact('brandId','status'),
        ]);
    }

    public function create(): View
    {
        return view('loans.form', $this->formData(new Loan([
            'currency'             => 'TZS',
            'interest_method'      => 'reducing',
            'tenor_months'         => 12,
            'start_date'           => Carbon::today()->toDateString(),
            'first_repayment_date' => Carbon::today()->addMonth()->toDateString(),
        ])));
    }

    public function store(LoanRequest $request, LoanService $svc): RedirectResponse
    {
        $data = $request->validated();
        $data['number']        = $svc->nextLoanNumber();
        $data['created_by_id'] = $request->user()?->id;
        $data['paid_total']    = 0;
        $data['balance']       = 0;
        $data['status']        = 'active';

        $loan = Loan::create($data);
        $svc->generateSchedule($loan);

        return redirect()->route('loans.show', $loan)
            ->with('success', "Loan {$loan->number} recorded · schedule of {$loan->tenor_months} installments generated.");
    }

    public function show(Loan $loan): View
    {
        $loan->load(['brand', 'lenderSupplier:id,name', 'createdBy:id,name', 'schedules', 'repayments.user:id,name', 'repayments.expense:id,number']);

        $next = $loan->schedules->firstWhere('status', '!=', 'paid');

        return view('loans.show', [
            'loan'     => $loan,
            'next'     => $next,
            'methods'  => Loan::METHODS,
            'statuses' => Loan::STATUSES,
        ]);
    }

    public function edit(Loan $loan): View
    {
        if ($loan->repayments()->exists()) {
            return view('loans.form', $this->formData($loan, locked: true));
        }
        return view('loans.form', $this->formData($loan));
    }

    public function update(LoanRequest $request, Loan $loan, LoanService $svc): RedirectResponse
    {
        if ($loan->repayments()->exists()) {
            return back()->with('error', 'Cannot edit a loan that already has repayments. Restructure or write off instead.');
        }
        $loan->update($request->validated());
        $svc->generateSchedule($loan);

        return redirect()->route('loans.show', $loan)
            ->with('success', "Loan {$loan->number} updated · schedule re-generated.");
    }

    public function destroy(Loan $loan): RedirectResponse
    {
        if ($loan->repayments()->exists()) {
            return back()->with('error', 'Cannot delete a loan with repayments.');
        }
        $number = $loan->number;
        $loan->delete();
        return redirect()->route('loans.index')->with('success', "Loan {$number} deleted.");
    }

    public function repay(Request $request, Loan $loan, LoanService $svc): RedirectResponse
    {
        if ($loan->status === 'settled') {
            return back()->with('error', 'Loan already settled.');
        }
        $data = $request->validate([
            'amount'           => ['required', 'numeric', 'min:0.01'],
            'method'           => ['required', 'string', 'max:24'],
            'reference'        => ['nullable', 'string', 'max:120'],
            'notes'            => ['nullable', 'string', 'max:500'],
            'payment_date'     => ['nullable', 'date'],
            'confirm_overpay'  => ['nullable', 'boolean'],
        ]);

        // Guard: if the amount exceeds what's due on the next unpaid installment,
        // force the user to tick a confirmation box first. Without this the
        // overpayment is silently rolled into the next installment, which is
        // surprising at best and an accidental double-deduction at worst.
        $nextDue = (float) ($loan->schedules()
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->orderBy('installment_no')
            ->limit(1)
            ->value(\DB::raw('total_due - paid_amount')) ?? 0);

        if ($nextDue > 0
            && (float) $data['amount'] > round($nextDue + 0.01, 2)
            && empty($data['confirm_overpay'])) {
            return back()
                ->withInput()
                ->withErrors([
                    'confirm_overpay' => sprintf(
                        'Amount %s exceeds the next installment (%s due). Tick "Apply overpayment to next installment" to confirm, or reduce the amount.',
                        number_format((float) $data['amount'], 2),
                        number_format($nextDue, 2),
                    ),
                ]);
        }

        $rep = $svc->recordRepayment(
            $loan,
            (float) $data['amount'],
            $data['method'],
            $data['reference'] ?? null,
            $data['notes'] ?? null,
            ! empty($data['payment_date']) ? Carbon::parse($data['payment_date']) : null,
            $request->user()?->id,
        );

        return back()->with('success', "Repayment {$rep->number} recorded · expense {$rep->expense?->number} created.");
    }

    public function writeOff(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $loan->forceFill([
            'status' => 'written_off',
            'notes'  => trim((string) $loan->notes . "\n\n[Written off " . now()->toDateString() . "] " . $data['reason']),
        ])->save();
        return back()->with('success', "Loan {$loan->number} written off.");
    }

    private function formData(Loan $loan, bool $locked = false): array
    {
        return [
            'loan'      => $loan,
            'brands'    => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id','name']),
            'methods'   => Loan::METHODS,
            'locked'    => $locked,
        ];
    }
}
