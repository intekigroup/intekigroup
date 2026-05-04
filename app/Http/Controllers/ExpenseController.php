<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\Brand;
use App\Models\Expense;
use App\Models\ExpenseAllocation;
use App\Models\ExpenseCategory;
use App\Models\InviteProEvent;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    private const STATUSES = [
        'draft'             => 'Draft',
        'pending_approval'  => 'Pending approval',
        'approved'          => 'Approved',
        'partial'           => 'Partial',
        'paid'              => 'Paid',
        'rejected'          => 'Rejected',
        'cancelled'         => 'Cancelled',
        'reversed'          => 'Reversed',
    ];

    private const TYPES = [
        'general'         => 'General',
        'project'         => 'Project',
        'printing_job'    => 'Printing job',
        'invitepro_event' => 'InvitePro event',
        'subscription'    => 'Subscription',
        'video_project'   => 'Video project',
        'staff'           => 'Staff',
        'supplier_bill'   => 'Supplier bill',
        'recurring'       => 'Recurring',
    ];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $status  = $request->query('status');
        $type    = $request->query('type');

        $expenses = Expense::query()
            ->with(['brand:id,name,color', 'category:id,name', 'supplier:id,name', 'staff:id,full_name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                  ->orWhere('description', 'like', "%{$q}%");
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->when($type, fn ($qb, $t) => $qb->where('expense_type', $t))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'count'    => Expense::count(),
            'total'    => (float) Expense::sum('amount'),
            'paid'     => (float) Expense::sum('paid_amount'),
            'pending'  => (float) Expense::where('status', 'pending_approval')->sum('amount'),
        ];

        return view('expenses.index', [
            'expenses' => $expenses,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'  => compact('q', 'brandId', 'status', 'type'),
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
            'totals'   => $totals,
        ]);
    }

    public function create(): View
    {
        $expense = new Expense([
            'expense_date' => Carbon::today()->toDateString(),
            'currency'     => 'TZS',
            'status'       => 'pending_approval',
            'expense_type' => 'general',
            'tax_included' => false,
            'amount'       => 0,
        ]);

        return view('expenses.form', [
            'expense'     => $expense,
            'allocations' => [],
            'brands'      => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'categories'  => ExpenseCategory::where('is_active', true)->orderBy('group')->orderBy('name')->get(['id','name','group']),
            'suppliers'   => Supplier::where('is_active', true)->orderBy('name')->get(['id','name']),
            'staff'       => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name']),
            'events'      => InviteProEvent::orderByDesc('event_date')->get(['id','number','name','brand_id','client_id']),
            'statuses'    => self::STATUSES,
            'types'       => self::TYPES,
        ]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $data        = $request->validated();
        $allocations = $data['allocations'] ?? [];
        unset($data['allocations']);

        $this->resolveAllocatable($data);

        $data['number']           = $this->nextNumber($data['brand_id']);
        $data['requested_by_id']  = $request->user()?->id;
        $data['paid_amount']      = 0;
        $data['balance']          = $data['amount'];

        $expense = DB::transaction(function () use ($data, $allocations) {
            $expense = Expense::create($data);
            foreach ($allocations as $row) {
                if (! empty($row['amount']) && ! empty($row['brand_id'])) {
                    ExpenseAllocation::create([
                        'expense_id'       => $expense->id,
                        'allocatable_type' => Brand::class,
                        'allocatable_id'   => $row['brand_id'],
                        'amount'           => $row['amount'],
                        'percentage'       => $data['amount'] > 0 ? round($row['amount'] / $data['amount'] * 100, 2) : 0,
                        'notes'            => $row['notes'] ?? null,
                    ]);
                }
            }
            return $expense;
        });

        if ($expense->status === 'pending_approval') {
            $this->notifyApprovers($expense, app(NotificationService::class));
        }

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', "Expense {$expense->number} created.");
    }

    private function notifyApprovers(Expense $expense, NotificationService $notif): void
    {
        $approvers = User::permission('expense.approve')
            ->whereHas('brands', fn ($b) => $expense->brand_id ? $b->where('brands.id', $expense->brand_id) : $b)
            ->get();

        $title = "Expense awaiting approval: {$expense->number}";
        $body  = number_format((float) $expense->amount, 2)
            . ($expense->description ? ' · ' . \Illuminate\Support\Str::limit($expense->description, 80) : '');
        $link  = route('expenses.show', $expense);

        foreach ($approvers as $u) {
            if ($expense->requested_by_id && $u->id === $expense->requested_by_id) continue;
            $notif->push($u, 'expense.pending', $title, $body, $link, $expense);
        }
    }

    public function show(Expense $expense): View
    {
        $expense->load(['brand', 'category', 'supplier', 'staff', 'requestedBy:id,name', 'approvedBy:id,name', 'paidBy:id,name', 'allocations']);

        $allocationBrands = collect();
        if ($expense->allocations->count()) {
            $brandIds = $expense->allocations
                ->where('allocatable_type', Brand::class)
                ->pluck('allocatable_id')
                ->unique();
            $allocationBrands = Brand::whereIn('id', $brandIds)->get(['id','name','color'])->keyBy('id');
        }

        return view('expenses.show', [
            'expense'          => $expense,
            'allocationBrands' => $allocationBrands,
            'statuses'         => self::STATUSES,
            'types'            => self::TYPES,
        ]);
    }

    public function edit(Expense $expense): View
    {
        $expense->load('allocations');
        $allocations = $expense->allocations
            ->where('allocatable_type', Brand::class)
            ->map(fn ($a) => [
                'brand_id' => $a->allocatable_id,
                'amount'   => (float) $a->amount,
                'notes'    => $a->notes,
            ])->all();

        return view('expenses.form', [
            'expense'     => $expense,
            'allocations' => $allocations,
            'brands'      => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'categories'  => ExpenseCategory::where('is_active', true)->orderBy('group')->orderBy('name')->get(['id','name','group']),
            'suppliers'   => Supplier::where('is_active', true)->orderBy('name')->get(['id','name']),
            'staff'       => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name']),
            'events'      => InviteProEvent::orderByDesc('event_date')->get(['id','number','name','brand_id','client_id']),
            'statuses'    => self::STATUSES,
            'types'       => self::TYPES,
        ]);
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $data        = $request->validated();
        $allocations = $data['allocations'] ?? [];
        unset($data['allocations']);

        $this->resolveAllocatable($data);

        $data['balance'] = max(0, round((float) $data['amount'] - (float) $expense->paid_amount, 2));

        DB::transaction(function () use ($expense, $data, $allocations) {
            $expense->update($data);
            $expense->allocations()->delete();
            foreach ($allocations as $row) {
                if (! empty($row['amount']) && ! empty($row['brand_id'])) {
                    ExpenseAllocation::create([
                        'expense_id'       => $expense->id,
                        'allocatable_type' => Brand::class,
                        'allocatable_id'   => $row['brand_id'],
                        'amount'           => $row['amount'],
                        'percentage'       => $data['amount'] > 0 ? round($row['amount'] / $data['amount'] * 100, 2) : 0,
                        'notes'            => $row['notes'] ?? null,
                    ]);
                }
            }
        });

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', "Expense {$expense->number} updated.");
    }

    public function approve(Request $request, Expense $expense): RedirectResponse
    {
        if (! in_array($expense->status, ['draft','pending_approval'])) {
            return back()->with('error', 'Only draft or pending expenses can be approved.');
        }

        $expense->update([
            'status'         => 'approved',
            'approved_by_id' => $request->user()?->id,
            'approved_at'    => now(),
        ]);

        return back()->with('success', "Expense {$expense->number} approved.");
    }

    public function reject(Request $request, Expense $expense): RedirectResponse
    {
        $request->validate(['rejection_reason' => ['required', 'string', 'max:500']]);

        $expense->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->input('rejection_reason'),
            'approved_by_id'   => $request->user()?->id,
            'approved_at'      => now(),
        ]);

        return back()->with('success', "Expense {$expense->number} rejected.");
    }

    public function markPaid(Request $request, Expense $expense): RedirectResponse
    {
        $data = $request->validate([
            'payment_date'      => ['required', 'date'],
            'payment_method'    => ['required', Rule::in(['cash','nmb','crdb','nbc','mpesa','airtel','halopesa','yas','selcom','transfer','cheque'])],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'paid_from_account' => ['nullable', 'string', 'max:120'],
        ]);

        if (! in_array($expense->status, ['approved','partial'])) {
            return back()->with('error', 'Only approved expenses can be marked paid. Approve it first.');
        }

        $expense->update(array_merge($data, [
            'paid_amount' => $expense->amount,
            'balance'     => 0,
            'paid_by_id'  => $request->user()?->id,
            'status'      => 'paid',
        ]));

        return back()->with('success', "Expense {$expense->number} marked paid.");
    }

    /**
     * Cancel a not-yet-paid expense. Captures a reason in the audit trail
     * via rejection_reason. Cannot be reversed once cancelled.
     */
    public function cancel(Request $request, Expense $expense): RedirectResponse
    {
        if (! in_array($expense->status, ['draft', 'pending_approval', 'approved'])) {
            return back()->with('error', 'Only draft, pending or approved expenses can be cancelled. Use Reverse for paid expenses.');
        }

        $data = $request->validate(['cancel_reason' => ['required', 'string', 'max:500']]);

        $expense->forceFill([
            'status'           => 'cancelled',
            'rejection_reason' => $data['cancel_reason'],
            'approved_by_id'   => $request->user()?->id,
            'approved_at'      => now(),
        ])->save();

        return back()->with('success', "Expense {$expense->number} cancelled.");
    }

    /**
     * Reverse a paid expense. This is the corrective path when finance
     * marks an expense paid by mistake. Status flips to 'reversed';
     * paid_amount and balance are zeroed; reason is required.
     * NOTE: this does not auto-issue an offsetting bank movement —
     * the bookkeeper must reconcile manually if money actually moved.
     */
    public function reverse(Request $request, Expense $expense): RedirectResponse
    {
        if ($expense->status !== 'paid') {
            return back()->with('error', 'Only paid expenses can be reversed.');
        }

        $data = $request->validate(['reverse_reason' => ['required', 'string', 'max:500']]);

        $expense->forceFill([
            'status'           => 'reversed',
            'paid_amount'      => 0,
            'balance'          => $expense->amount,
            'rejection_reason' => $data['reverse_reason'],
            'approved_by_id'   => $request->user()?->id,
        ])->save();

        return back()->with('success', "Expense {$expense->number} reversed. Reconcile the bank movement manually if money has already moved.");
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $number = $expense->number;
        $expense->delete();

        return redirect()
            ->route('expenses.index')
            ->with('success', "Expense {$number} archived.");
    }

    private function resolveAllocatable(array &$data): void
    {
        $eventId = $data['event_id'] ?? null;
        unset($data['event_id']);

        if (($data['expense_type'] ?? null) === 'invitepro_event' && $eventId) {
            $data['allocation_type']  = 'invitepro_event';
            $data['allocatable_type'] = InviteProEvent::class;
            $data['allocatable_id']   = (int) $eventId;
        } else {
            $data['allocatable_type'] = null;
            $data['allocatable_id']   = null;
        }
    }

    private function nextNumber(int $brandId): string
    {
        $brand  = Brand::find($brandId);
        $prefix = ($brand?->code ?: 'EXP') . '-EXP';
        $year   = date('Y');
        $count  = Expense::where('brand_id', $brandId)
            ->whereYear('created_at', $year)
            ->withTrashed()
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
