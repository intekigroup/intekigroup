<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\LoanSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LoanService
{
    /**
     * Generate the repayment schedule for a loan and update its totals.
     * Wipes any existing schedules first (call only on creation or restructure).
     */
    public function generateSchedule(Loan $loan): void
    {
        DB::transaction(function () use ($loan) {
            $loan->schedules()->delete();

            $n          = max(1, (int) $loan->tenor_months);
            $principal  = (float) $loan->principal;
            $rateAnnual = (float) $loan->interest_rate / 100.0;
            $rateMonth  = $rateAnnual / 12.0;
            $method     = $loan->interest_method;

            $rows = [];
            $totalInterest = 0.0;

            if ($method === 'reducing' && $rateMonth > 0) {
                $emi = $principal * $rateMonth / (1 - pow(1 + $rateMonth, -$n));
                $remaining = $principal;
                for ($i = 1; $i <= $n; $i++) {
                    $interest      = round($remaining * $rateMonth, 2);
                    $principalPart = round($emi - $interest, 2);
                    if ($i === $n) {
                        $principalPart = round($remaining, 2);
                    }
                    $remaining = round($remaining - $principalPart, 2);
                    $rows[] = ['p' => $principalPart, 'i' => $interest];
                    $totalInterest += $interest;
                }
            } elseif ($method === 'flat' && $rateAnnual > 0) {
                $tenorYears       = $n / 12.0;
                $totalInterest    = round($principal * $rateAnnual * $tenorYears, 2);
                $monthlyInterest  = round($totalInterest / $n, 2);
                $monthlyPrincipal = round($principal / $n, 2);
                $cumP = 0.0; $cumI = 0.0;
                for ($i = 1; $i <= $n; $i++) {
                    $p  = ($i === $n) ? round($principal     - $cumP, 2) : $monthlyPrincipal;
                    $iv = ($i === $n) ? round($totalInterest - $cumI, 2) : $monthlyInterest;
                    $rows[] = ['p' => $p, 'i' => $iv];
                    $cumP += $p; $cumI += $iv;
                }
            } else {
                $monthly = round($principal / $n, 2);
                $cumP = 0.0;
                for ($i = 1; $i <= $n; $i++) {
                    $p = ($i === $n) ? round($principal - $cumP, 2) : $monthly;
                    $rows[] = ['p' => $p, 'i' => 0];
                    $cumP += $p;
                }
            }

            $due = Carbon::parse($loan->first_repayment_date);
            foreach ($rows as $idx => $row) {
                LoanSchedule::create([
                    'loan_id'        => $loan->id,
                    'installment_no' => $idx + 1,
                    'due_date'       => $due->copy()->addMonthsNoOverflow($idx)->toDateString(),
                    'principal_due'  => $row['p'],
                    'interest_due'   => $row['i'],
                    'total_due'      => round($row['p'] + $row['i'], 2),
                    'status'         => 'pending',
                ]);
            }

            $loan->forceFill([
                'total_interest'  => round($totalInterest, 2),
                'total_repayable' => round($principal + $totalInterest, 2),
                'paid_total'      => 0,
                'balance'         => round($principal + $totalInterest, 2),
                'status'          => 'active',
            ])->save();
        });
    }

    /**
     * Apply a repayment: allocate against earliest unpaid schedule(s) interest-first then principal,
     * auto-create an Expense, update loan totals.
     */
    public function recordRepayment(
        Loan $loan,
        float $amount,
        string $method,
        ?string $reference,
        ?string $notes,
        ?\DateTimeInterface $date = null,
        ?int $userId = null,
    ): LoanRepayment {
        return DB::transaction(function () use ($loan, $amount, $method, $reference, $notes, $date, $userId) {
            $when = Carbon::parse($date ?? now())->toDateString();
            $remaining = round((float) $amount, 2);
            $allocPrincipal = 0.0;
            $allocInterest  = 0.0;

            $schedules = $loan->schedules()
                ->whereIn('status', ['pending', 'partial', 'overdue'])
                ->orderBy('installment_no')
                ->lockForUpdate()
                ->get();

            foreach ($schedules as $s) {
                if ($remaining <= 0) break;

                $iLeft = max(0, round((float) $s->interest_due  - (float) $s->interest_paid, 2));
                $pLeft = max(0, round((float) $s->principal_due - (float) $s->principal_paid, 2));

                $iPay = min($iLeft, $remaining); $remaining = round($remaining - $iPay, 2); $allocInterest  += $iPay;
                $pPay = min($pLeft, $remaining); $remaining = round($remaining - $pPay, 2); $allocPrincipal += $pPay;

                $newIPaid = round((float) $s->interest_paid  + $iPay, 2);
                $newPPaid = round((float) $s->principal_paid + $pPay, 2);
                $newAmt   = round($newIPaid + $newPPaid, 2);
                $fullyPaid = ($newIPaid >= (float) $s->interest_due) && ($newPPaid >= (float) $s->principal_due);

                $s->forceFill([
                    'interest_paid'  => $newIPaid,
                    'principal_paid' => $newPPaid,
                    'paid_amount'    => $newAmt,
                    'paid_at'        => $fullyPaid ? $when : $s->paid_at,
                    'status'         => $fullyPaid ? 'paid' : ($newAmt > 0 ? 'partial' : $s->status),
                ])->save();
            }

            if ($remaining > 0) {
                $last = $loan->schedules()->orderByDesc('installment_no')->first();
                if ($last) {
                    $last->forceFill([
                        'principal_paid' => round((float) $last->principal_paid + $remaining, 2),
                        'paid_amount'    => round((float) $last->paid_amount    + $remaining, 2),
                    ])->save();
                    $allocPrincipal += $remaining;
                    $remaining = 0;
                }
            }

            $rep = LoanRepayment::create([
                'number'          => $this->nextRepaymentNumber(),
                'loan_id'         => $loan->id,
                'user_id'         => $userId,
                'payment_date'    => $when,
                'amount'          => round($amount, 2),
                'principal_paid'  => round($allocPrincipal, 2),
                'interest_paid'   => round($allocInterest, 2),
                'method'          => $method,
                'reference'       => $reference,
                'notes'           => $notes,
            ]);

            $expense = Expense::create([
                'number'           => $this->nextExpenseNumber(),
                'brand_id'         => $loan->brand_id,
                'requested_by_id'  => $userId,
                'paid_by_id'       => $userId,
                'expense_type'     => 'general',
                'allocation_type'  => 'general',
                'allocatable_type' => Loan::class,
                'allocatable_id'   => $loan->id,
                'expense_date'     => $when,
                'description'      => "Loan repayment {$rep->number} for loan {$loan->number} ({$loan->lender_name})",
                'amount'           => round($amount, 2),
                'paid_amount'      => round($amount, 2),
                'balance'          => 0,
                'currency'         => $loan->currency,
                'status'           => 'paid',
                'payment_method'   => $method,
                'payment_reference'=> $reference,
                'payment_date'     => $when,
            ]);
            $rep->forceFill(['expense_id' => $expense->id])->save();

            $newPaid = round((float) $loan->paid_total + (float) $amount, 2);
            $newBal  = max(0, round((float) $loan->total_repayable - $newPaid, 2));
            $loan->forceFill([
                'paid_total' => $newPaid,
                'balance'    => $newBal,
                'status'     => $newBal <= 0 ? 'settled' : $loan->status,
            ])->save();

            return $rep;
        });
    }

    public function nextLoanNumber(): string
    {
        $next = (int) (Loan::max('id') ?? 0) + 1;
        return 'LN-' . date('Y') . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function nextRepaymentNumber(): string
    {
        $next = (int) (LoanRepayment::max('id') ?? 0) + 1;
        return 'LRP-' . date('Y') . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    private function nextExpenseNumber(): string
    {
        $next = (int) (Expense::withTrashed()->max('id') ?? 0) + 1;
        return 'EXP-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
