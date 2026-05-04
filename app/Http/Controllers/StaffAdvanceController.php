<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use App\Models\StaffAdvance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffAdvanceController extends Controller
{
    public function index(Request $request): View
    {
        $status  = $request->query('status');
        $staffId = $request->query('staff_id');

        $advances = StaffAdvance::query()
            ->with(['staff:id,full_name,staff_code', 'approvedBy:id,name'])
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->when($staffId, fn ($qb, $sid) => $qb->where('staff_id', $sid))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'pending'      => (float) StaffAdvance::where('status', 'pending')->sum('amount'),
            'outstanding'  => (float) StaffAdvance::whereIn('status', ['approved','paid'])->sum('outstanding'),
            'paid_total'   => (float) StaffAdvance::sum('paid_amount'),
        ];

        return view('hrm.advances.index', [
            'advances' => $advances,
            'staff'    => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name']),
            'filters'  => compact('status', 'staffId'),
            'totals'   => $totals,
        ]);
    }

    public function create(): View
    {
        return view('hrm.advances.form', [
            'advance' => new StaffAdvance([
                'deduction_method' => 'once',
                'status'           => 'pending',
                'deduction_month'  => Carbon::today()->addMonth()->startOfMonth()->toDateString(),
                'amount'           => 0,
            ]),
            'staff'   => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name','basic_salary']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id'           => ['required', 'exists:staff,id'],
            'amount'             => ['required', 'numeric', 'min:0.01'],
            'reason'             => ['required', 'string'],
            'deduction_method'   => ['required', Rule::in(['once','installments'])],
            'deduction_month'    => ['required', 'date'],
            'installment_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $data['number']      = $this->nextAdvanceNumber();
        $data['status']      = 'pending';
        $data['paid_amount'] = 0;
        $data['outstanding'] = $data['amount'];

        $advance = StaffAdvance::create($data);

        return redirect()
            ->route('hrm.advances.index')
            ->with('success', "Advance {$advance->number} requested.");
    }

    public function approve(Request $request, StaffAdvance $advance): RedirectResponse
    {
        if ($advance->status !== 'pending') {
            return back()->with('error', 'Only pending advances can be approved.');
        }

        $advance->update([
            'status'         => 'approved',
            'approved_by_id' => $request->user()?->id,
        ]);

        return back()->with('success', "Advance {$advance->number} approved.");
    }

    public function reject(Request $request, StaffAdvance $advance): RedirectResponse
    {
        if ($advance->status !== 'pending') {
            return back()->with('error', 'Only pending advances can be rejected.');
        }

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $advance->forceFill([
            'status'           => 'rejected',
            'approved_by_id'   => $request->user()?->id,
            'rejection_reason' => $data['rejection_reason'],
        ])->save();

        return back()->with('success', "Advance {$advance->number} rejected.");
    }

    public function markPaid(Request $request, StaffAdvance $advance): RedirectResponse
    {
        if (! in_array($advance->status, ['approved','pending'])) {
            return back()->with('error', 'This advance cannot be marked paid in its current status.');
        }

        $advance->update([
            'status'      => 'paid',
            'paid_amount' => $advance->amount,
            'outstanding' => $advance->amount, // outstanding = pending payroll deduction
            'paid_at'     => Carbon::today(),
        ]);

        return back()->with('success', "Advance {$advance->number} marked paid.");
    }

    private function nextAdvanceNumber(): string
    {
        $year = date('Y');
        $count = StaffAdvance::whereYear('created_at', $year)->count() + 1;
        return 'ADV-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
