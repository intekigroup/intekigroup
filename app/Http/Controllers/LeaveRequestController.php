<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status  = $request->query('status');
        $staffId = $request->query('staff_id');

        $leaves = LeaveRequest::query()
            ->with(['staff:id,full_name,staff_code', 'approvedBy:id,name'])
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->when($staffId, fn ($qb, $sid) => $qb->where('staff_id', $sid))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'pending'  => LeaveRequest::where('status', 'pending')->count(),
            'approved' => LeaveRequest::where('status', 'approved')->count(),
            'rejected' => LeaveRequest::where('status', 'rejected')->count(),
        ];

        return view('hrm.leaves.index', [
            'leaves'  => $leaves,
            'staff'   => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name']),
            'filters' => compact('status', 'staffId'),
            'totals'  => $totals,
        ]);
    }

    public function create(Request $request): View
    {
        return view('hrm.leaves.form', [
            'leave' => new LeaveRequest([
                'leave_type' => 'annual',
                'status'     => 'pending',
                'start_date' => Carbon::today()->toDateString(),
                'end_date'   => Carbon::today()->toDateString(),
            ]),
            'staff' => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name','staff_code']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id'          => ['required', 'exists:staff,id'],
            'leave_type'        => ['required', Rule::in(['annual','sick','emergency','maternity','unpaid','study','off'])],
            'start_date'        => ['required', 'date'],
            'end_date'          => ['required', 'date', 'after_or_equal:start_date'],
            'reason'            => ['required', 'string'],
            'handover_staff_id' => ['nullable', 'exists:staff,id'],
        ]);

        $start = Carbon::parse($data['start_date']);
        $end   = Carbon::parse($data['end_date']);
        $data['total_days'] = $start->diffInDays($end) + 1;
        $data['status']     = 'pending';

        $leave = LeaveRequest::create($data);

        return redirect()
            ->route('hrm.leaves.index')
            ->with('success', "Leave request for {$leave->total_days} day(s) submitted.");
    }

    public function approve(Request $request, LeaveRequest $leave): RedirectResponse
    {
        if ($leave->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be approved.');
        }

        $leave->update([
            'status'         => 'approved',
            'approved_by_id' => $request->user()?->id,
            'decided_at'     => now(),
        ]);

        return back()->with('success', 'Leave approved.');
    }

    public function reject(Request $request, LeaveRequest $leave): RedirectResponse
    {
        if ($leave->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be rejected.');
        }

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $leave->forceFill([
            'status'           => 'rejected',
            'approved_by_id'   => $request->user()?->id,
            'decided_at'       => now(),
            'rejection_reason' => $data['rejection_reason'],
        ])->save();

        return back()->with('success', 'Leave rejected.');
    }
}
