<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Loan;
use App\Models\LoanSchedule;
use App\Models\Payment;
use App\Models\PayrollRun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ApprovalInboxService
{
    /**
     * @return Collection<int, array{
     *   kind:string, id:int, key:string, amount:float, currency:string,
     *   label:string, brand:?string, due_at:?string, age_days:int,
     *   can_approve:bool, route:?string, route_id:?int
     * }>
     */
    public function collect(?int $brandId = null, ?string $kindFilter = null): Collection
    {
        $items = collect();
        $today = Carbon::today();

        if (! $kindFilter || $kindFilter === 'expense') {
            $expenses = Expense::query()
                ->where('status', 'pending_approval')
                ->where('balance', '>', 0)
                ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
                ->with(['brand:id,name', 'supplier:id,name'])
                ->get(['id','number','brand_id','supplier_id','expense_date','amount','currency','description']);
            foreach ($expenses as $e) {
                $items->push([
                    'kind'        => 'expense',
                    'id'          => $e->id,
                    'key'         => 'expense:' . $e->id,
                    'amount'      => (float) $e->amount,
                    'currency'    => $e->currency ?: 'TZS',
                    'label'       => $e->number . ' · ' . ($e->supplier?->name ?? '—') . ' · ' . \Illuminate\Support\Str::limit((string) $e->description, 60),
                    'brand'       => $e->brand?->name,
                    'due_at'      => $e->expense_date?->toDateString(),
                    'age_days'    => $e->expense_date ? (int) $today->diffInDays($e->expense_date, false) * -1 : 0,
                    'can_approve' => true,
                    'route'       => 'expenses.show',
                    'route_id'    => $e->id,
                ]);
            }
        }

        if (! $kindFilter || $kindFilter === 'payroll') {
            $runs = PayrollRun::query()
                ->where('status', 'pending_approval')
                ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
                ->with(['brand:id,name'])
                ->get(['id','number','brand_id','period_month','net_total','status']);
            foreach ($runs as $r) {
                $items->push([
                    'kind'        => 'payroll',
                    'id'          => $r->id,
                    'key'         => 'payroll:' . $r->id,
                    'amount'      => (float) $r->net_total,
                    'currency'    => 'TZS',
                    'label'       => $r->number . ' · ' . Carbon::parse($r->period_month)->format('M Y') . ' payroll',
                    'brand'       => $r->brand?->name,
                    'due_at'      => Carbon::parse($r->period_month)->endOfMonth()->toDateString(),
                    'age_days'    => 0,
                    'can_approve' => true,
                    'route'       => 'payroll.show',
                    'route_id'    => $r->id,
                ]);
            }
        }

        if (! $kindFilter || $kindFilter === 'payment') {
            $payments = Payment::query()
                ->where('status', 'pending_review')
                ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
                ->with(['brand:id,name', 'invoice:id,number', 'client:id,name'])
                ->get(['id','number','brand_id','invoice_id','client_id','payment_date','amount','method','reference','source','status']);
            foreach ($payments as $p) {
                $items->push([
                    'kind'        => 'payment',
                    'id'          => $p->id,
                    'key'         => 'payment:' . $p->id,
                    'amount'      => (float) $p->amount,
                    'currency'    => 'TZS',
                    'label'       => $p->number . ' · ' . ($p->client?->name ?? '—') . ' · ' . ($p->invoice?->number ?? '—') . ' · ' . ucfirst($p->method) . ($p->reference ? " · ref {$p->reference}" : ''),
                    'brand'       => $p->brand?->name,
                    'due_at'      => $p->payment_date?->toDateString(),
                    'age_days'    => $p->payment_date ? (int) $today->diffInDays($p->payment_date, false) * -1 : 0,
                    'can_approve' => false, // confirmed via Payment show with proof preview
                    'route'       => 'payments.show',
                    'route_id'    => $p->id,
                ]);
            }
        }

        if (! $kindFilter || $kindFilter === 'loan') {
            $cutoff = $today->copy()->addDays(7)->toDateString();
            $schedules = LoanSchedule::query()
                ->whereIn('status', ['pending','partial','overdue'])
                ->whereDate('due_date', '<=', $cutoff)
                ->whereRaw('paid_amount < total_due')
                ->whereHas('loan', function ($q) use ($brandId) {
                    if ($brandId) $q->where('brand_id', $brandId);
                })
                ->with('loan:id,number,brand_id,lender_name,balance,currency')
                ->get();
            foreach ($schedules as $s) {
                $remaining = round((float) $s->total_due - (float) $s->paid_amount, 2);
                if ($remaining <= 0) continue;
                $items->push([
                    'kind'        => 'loan',
                    'id'          => $s->id,
                    'key'         => 'loan:' . $s->id,
                    'amount'      => $remaining,
                    'currency'    => $s->loan->currency ?? 'TZS',
                    'label'       => $s->loan->number . ' #' . $s->installment_no . ' · ' . $s->loan->lender_name,
                    'brand'       => null,
                    'due_at'      => $s->due_date?->toDateString(),
                    'age_days'    => $s->due_date ? (int) $today->diffInDays($s->due_date, false) * -1 : 0,
                    'can_approve' => false, // loans are paid, not approved
                    'route'       => 'loans.show',
                    'route_id'    => $s->loan_id,
                ]);
            }
        }

        return $items->sortBy([['due_at', 'asc'], ['amount', 'desc']])->values();
    }

    /** Approve in bulk. Returns counts. */
    public function bulkApprove(array $keys, ?int $userId): array
    {
        $approved = 0; $skipped = 0;
        foreach ($keys as $k) {
            [$kind, $id] = array_pad(explode(':', $k, 2), 2, null);
            if (! $kind || ! $id) { $skipped++; continue; }
            $id = (int) $id;

            switch ($kind) {
                case 'expense':
                    $e = Expense::find($id);
                    if ($e && $e->status === 'pending_approval') {
                        $e->forceFill(['status' => 'approved', 'approved_by_id' => $userId, 'approved_at' => now()])->save();
                        $approved++;
                    } else $skipped++;
                    break;
                case 'payroll':
                    $r = PayrollRun::find($id);
                    if ($r && $r->status === 'pending_approval') {
                        $r->forceFill(['status' => 'approved', 'approved_by_id' => $userId])->save();
                        $approved++;
                    } else $skipped++;
                    break;
                default:
                    $skipped++;
            }
        }
        return ['approved' => $approved, 'skipped' => $skipped];
    }

    /** Reject in bulk with a shared reason. Returns counts. */
    public function bulkReject(array $keys, ?int $userId, string $reason): array
    {
        $rejected = 0; $skipped = 0;
        foreach ($keys as $k) {
            [$kind, $id] = array_pad(explode(':', $k, 2), 2, null);
            if (! $kind || ! $id) { $skipped++; continue; }
            $id = (int) $id;

            switch ($kind) {
                case 'expense':
                    $e = Expense::find($id);
                    if ($e && $e->status === 'pending_approval') {
                        $e->forceFill([
                            'status'           => 'rejected',
                            'rejection_reason' => $reason,
                            'approved_by_id'   => $userId,
                            'approved_at'      => now(),
                        ])->save();
                        $rejected++;
                    } else $skipped++;
                    break;
                case 'payroll':
                    $r = PayrollRun::find($id);
                    if ($r && $r->status === 'pending_approval') {
                        $r->forceFill(['status' => 'rejected', 'approved_by_id' => $userId])->save();
                        $rejected++;
                    } else $skipped++;
                    break;
                default:
                    $skipped++;
            }
        }
        return ['rejected' => $rejected, 'skipped' => $skipped];
    }
}
