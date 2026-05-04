<?php

namespace App\Http\Controllers;

use App\Http\Requests\PayrollRunRequest;
use App\Models\Brand;
use App\Models\Expense;
use App\Models\PayrollLine;
use App\Models\PayrollRun;
use App\Models\Staff;
use App\Models\StaffAdvance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PayrollController extends Controller
{
    private const STATUSES = [
        'draft'             => 'Draft',
        'pending_approval'  => 'Pending approval',
        'approved'          => 'Approved',
        'partial'           => 'Partial',
        'paid'              => 'Paid',
        'rejected'          => 'Rejected',
        'locked'            => 'Locked',
        'cancelled'         => 'Cancelled',
    ];

    public function index(Request $request): View
    {
        $brandId = $request->query('brand_id');
        $status  = $request->query('status');

        $runs = PayrollRun::query()
            ->with(['brand:id,name,color', 'preparedBy:id,name', 'approvedBy:id,name'])
            ->withCount('lines')
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->orderByDesc('period_month')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'count'   => PayrollRun::count(),
            'pending' => PayrollRun::whereIn('status', ['draft','pending_approval'])->count(),
            'gross'   => (float) PayrollRun::sum('gross_total'),
            'net'     => (float) PayrollRun::sum('net_total'),
        ];

        return view('payroll.index', [
            'runs'     => $runs,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'  => compact('brandId', 'status'),
            'statuses' => self::STATUSES,
            'totals'   => $totals,
        ]);
    }

    public function create(): View
    {
        return view('payroll.form', [
            'run'    => new PayrollRun([
                'period_month' => Carbon::today()->startOfMonth()->toDateString(),
                'status'       => 'draft',
            ]),
            'brands' => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
        ]);
    }

    public function store(PayrollRunRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['number']         = $this->nextNumber();
        $data['prepared_by_id'] = $request->user()?->id;
        $data['period_month']   = Carbon::parse($data['period_month'])->startOfMonth()->toDateString();

        $run = DB::transaction(function () use ($data) {
            $run = PayrollRun::create($data);
            $this->generateLines($run);
            $this->recomputeTotals($run);
            return $run;
        });

        return redirect()
            ->route('payroll.show', $run)
            ->with('success', "Payroll run {$run->number} created with {$run->lines()->count()} lines.");
    }

    public function show(PayrollRun $payroll): View
    {
        $payroll->load(['brand', 'preparedBy:id,name', 'approvedBy:id,name', 'lines.staff:id,full_name,staff_code']);

        return view('payroll.show', [
            'run'      => $payroll,
            'statuses' => self::STATUSES,
        ]);
    }

    public function updateLine(Request $request, PayrollLine $line): RedirectResponse
    {
        if ($line->payrollRun?->is_locked) {
            return back()->with('error', 'This payroll run is locked.');
        }

        $data = $request->validate([
            'allowances'       => ['nullable', 'numeric', 'min:0'],
            'overtime'         => ['nullable', 'numeric', 'min:0'],
            'commission'       => ['nullable', 'numeric', 'min:0'],
            'bonus'            => ['nullable', 'numeric', 'min:0'],
            'absence_deduction'=> ['nullable', 'numeric', 'min:0'],
            'other_deduction'  => ['nullable', 'numeric', 'min:0'],
            'payment_method'   => ['nullable', 'in:bank,cash,mobile_money'],
        ]);

        $earnings   = (float) $line->basic_salary
                    + (float) ($data['allowances']  ?? $line->allowances)
                    + (float) ($data['overtime']    ?? $line->overtime)
                    + (float) ($data['commission']  ?? $line->commission)
                    + (float) ($data['bonus']       ?? $line->bonus);
        $deductions = (float) $line->advance_deduction
                    + (float) ($data['absence_deduction'] ?? $line->absence_deduction)
                    + (float) ($data['other_deduction']   ?? $line->other_deduction);

        $line->update(array_merge($data, [
            'gross_pay' => round($earnings, 2),
            'net_pay'   => round($earnings - $deductions, 2),
        ]));

        $this->recomputeTotals($line->payrollRun);

        return back()->with('success', 'Line updated.');
    }

    public function approve(Request $request, PayrollRun $payroll): RedirectResponse
    {
        if (! in_array($payroll->status, ['draft','pending_approval'])) {
            return back()->with('error', 'Only draft or pending runs can be approved.');
        }

        $payroll->update([
            'status'         => 'approved',
            'approved_by_id' => $request->user()?->id,
        ]);

        return back()->with('success', "Payroll run {$payroll->number} approved.");
    }

    public function payAll(Request $request, PayrollRun $payroll): RedirectResponse
    {
        if (! in_array($payroll->status, ['approved','partial'])) {
            return back()->with('error', 'Only approved runs can be paid.');
        }

        $expense = DB::transaction(function () use ($payroll, $request) {
            $today = Carbon::today();

            foreach ($payroll->lines as $line) {
                if ($line->status !== 'paid') {
                    $line->update(['status' => 'paid', 'paid_at' => $today]);

                    if ($line->advance_deduction > 0) {
                        $this->settleAdvances($line->staff_id, (float) $line->advance_deduction);
                    }
                }
            }

            $payroll->update([
                'status'       => 'paid',
                'is_locked'    => true,
                'payment_date' => $today,
            ]);

            return $this->postPayrollExpense($payroll, $request);
        });

        $msg = "Payroll run {$payroll->number} paid and locked.";
        if ($expense) $msg .= " Expense {$expense->number} posted.";
        return back()->with('success', $msg);
    }

    /**
     * Post Expense rows for the run's net total so payroll shows up in
     * cashflow / P&L / bank reconciliation.
     *
     * - Single-brand run → one Expense for the full net total.
     * - Multi-brand run (brand_id null) → one Expense per primary-brand bucket
     *   of staff. Returns the first Expense for the success flash.
     */
    private function postPayrollExpense(PayrollRun $run, Request $request): ?Expense
    {
        $netTotal = (float) $run->net_total;
        if ($netTotal <= 0) return null;

        $period = Carbon::parse($run->period_month)->format('Y-m');

        if ($run->brand_id) {
            return $this->createPayrollExpense($run, (int) $run->brand_id, $netTotal, $run->lines()->count(), $period, $request);
        }

        // Multi-brand: bucket lines by staff's primary brand.
        $byBrand = []; // [brand_id => ['amount' => float, 'count' => int]]
        foreach ($run->lines()->with('staff.brands')->get() as $line) {
            $brandId = $line->staff?->brands?->firstWhere('pivot.is_primary', true)?->id
                    ?? $line->staff?->brands?->first()?->id;
            if (! $brandId) continue;
            $byBrand[$brandId] ??= ['amount' => 0.0, 'count' => 0];
            $byBrand[$brandId]['amount'] += (float) $line->net_pay;
            $byBrand[$brandId]['count']  += 1;
        }

        if (empty($byBrand)) return null;

        $first = null;
        foreach ($byBrand as $brandId => $bucket) {
            if ($bucket['amount'] <= 0) continue;
            $exp = $this->createPayrollExpense($run, (int) $brandId, $bucket['amount'], $bucket['count'], $period, $request);
            $first ??= $exp;
        }
        return $first;
    }

    private function createPayrollExpense(PayrollRun $run, int $brandId, float $amount, int $lineCount, string $period, Request $request): Expense
    {
        $brand  = Brand::find($brandId);
        $count  = Expense::where('expense_type', 'staff')
                        ->where('brand_id', $brandId)
                        ->whereYear('created_at', date('Y'))
                        ->count() + 1;
        $number = ($brand?->code ?: 'EXP') . '-PAY-' . date('Y') . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);

        return Expense::create([
            'number'           => $number,
            'brand_id'         => $brandId,
            'expense_type'     => 'staff',
            'expense_date'     => $run->payment_date ?? Carbon::today(),
            'currency'         => 'TZS',
            'amount'           => $amount,
            'tax_included'     => false,
            'tax_amount'       => 0,
            'paid_amount'      => $amount,
            'balance'          => 0,
            'status'           => 'paid',
            'description'      => "Payroll {$run->number} · period {$period} · {$lineCount} staff",
            'requested_by_id'  => $run->prepared_by_id,
            'approved_by_id'   => $run->approved_by_id,
            'paid_by_id'       => $request->user()?->id,
            'paid_from_account'=> 'Payroll account',
            'payment_method'   => 'transfer',
            'payment_reference'=> $run->number,
        ]);
    }

    /**
     * Reverse a paid payroll run: flips status, unlocks, restores advances,
     * tags the linked Expense rows as reversed. Mirror of expense reverse —
     * the bookkeeper still has to reconcile the bank movement manually if money
     * has already moved.
     */
    public function reverse(Request $request, PayrollRun $payroll): RedirectResponse
    {
        if ($payroll->status !== 'paid') {
            return back()->with('error', 'Only paid runs can be reversed.');
        }

        $data = $request->validate(['reverse_reason' => ['required', 'string', 'max:500']]);

        DB::transaction(function () use ($payroll, $data) {
            foreach ($payroll->lines as $line) {
                if ($line->advance_deduction > 0) {
                    StaffAdvance::where('staff_id', $line->staff_id)
                        ->whereIn('status', ['paid', 'settled'])
                        ->orderByDesc('created_at')
                        ->limit(1)
                        ->update([
                            'outstanding' => DB::raw('outstanding + ' . (float) $line->advance_deduction),
                            'status'      => 'paid',
                        ]);
                }
                $line->update(['status' => 'reversed', 'paid_at' => null]);
            }

            $payroll->forceFill([
                'status'       => 'cancelled',
                'is_locked'    => false,
                'payment_date' => null,
            ])->save();

            Expense::where('payment_reference', $payroll->number)
                ->where('expense_type', 'staff')
                ->update([
                    'status'           => 'reversed',
                    'rejection_reason' => 'Payroll reversed: ' . $data['reverse_reason'],
                ]);
        });

        return back()->with('success', "Payroll {$payroll->number} reversed. Reconcile the bank movement manually if money has already moved.");
    }

    public function destroy(PayrollRun $payroll): RedirectResponse
    {
        if ($payroll->is_locked || $payroll->status === 'paid') {
            return back()->with('error', 'Locked or paid runs cannot be deleted.');
        }

        $number = $payroll->number;
        $payroll->delete();

        return redirect()->route('payroll.index')->with('success', "Payroll {$number} deleted.");
    }

    private function generateLines(PayrollRun $run): void
    {
        $query = Staff::where('status', 'active');
        if ($run->brand_id) {
            $query->whereHas('brands', fn ($q) => $q->where('brands.id', $run->brand_id));
        }

        foreach ($query->get() as $staff) {
            $advanceDeduction = $this->advanceDeductionFor($staff->id);

            $earnings   = (float) $staff->basic_salary;
            $deductions = $advanceDeduction;

            PayrollLine::create([
                'payroll_run_id'    => $run->id,
                'staff_id'          => $staff->id,
                'basic_salary'      => $staff->basic_salary,
                'allowances'        => 0,
                'overtime'          => 0,
                'commission'        => 0,
                'bonus'             => 0,
                'advance_deduction' => $advanceDeduction,
                'absence_deduction' => 0,
                'other_deduction'   => 0,
                'gross_pay'         => round($earnings, 2),
                'net_pay'           => round($earnings - $deductions, 2),
                'payment_method'    => $staff->payment_method ?? 'bank',
                'status'            => 'draft',
            ]);
        }
    }

    private function advanceDeductionFor(int $staffId): float
    {
        return (float) StaffAdvance::where('staff_id', $staffId)
            ->where('status', 'paid')
            ->where('outstanding', '>', 0)
            ->sum('outstanding');
    }

    private function settleAdvances(int $staffId, float $deductionAmount): void
    {
        $remaining = $deductionAmount;
        $advances = StaffAdvance::where('staff_id', $staffId)
            ->where('status', 'paid')
            ->where('outstanding', '>', 0)
            ->orderBy('created_at')
            ->lockForUpdate()
            ->get();

        foreach ($advances as $adv) {
            if ($remaining <= 0) break;

            $applied = min($remaining, (float) $adv->outstanding);
            $newOutstanding = round((float) $adv->outstanding - $applied, 2);

            $adv->update([
                'outstanding' => $newOutstanding,
                'status'      => $newOutstanding <= 0 ? 'settled' : 'paid',
            ]);

            $remaining -= $applied;
        }
    }

    private function recomputeTotals(PayrollRun $run): void
    {
        $lines = $run->lines()->get();
        $gross = round((float) $lines->sum('gross_pay'), 2);
        $net   = round((float) $lines->sum('net_pay'), 2);
        $deduction = round($gross - $net, 2);

        $run->update([
            'gross_total'     => $gross,
            'deduction_total' => $deduction,
            'net_total'       => $net,
        ]);
    }

    private function nextNumber(): string
    {
        $year = date('Y');
        $count = PayrollRun::whereYear('created_at', $year)->count() + 1;
        return 'PAY-' . $year . '-' . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
    }
}
