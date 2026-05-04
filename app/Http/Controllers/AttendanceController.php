<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $date     = $request->query('date', Carbon::today()->toDateString());
        $staffId  = $request->query('staff_id');
        $status   = $request->query('status');

        $rows = Attendance::query()
            ->with('staff:id,full_name,staff_code')
            ->whereDate('date', $date)
            ->when($staffId, fn ($qb, $sid) => $qb->where('staff_id', $sid))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->orderBy('check_in')
            ->paginate(50)
            ->withQueryString();

        $totalActive = Staff::where('status', 'active')->count();
        $todayCounts = Attendance::whereDate('date', $date)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')->pluck('c', 'status');

        return view('hrm.attendance.index', [
            'rows'        => $rows,
            'staff'       => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name','staff_code']),
            'date'        => $date,
            'filters'     => compact('staffId', 'status', 'date'),
            'totalActive' => $totalActive,
            'todayCounts' => $todayCounts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id'      => ['required', 'exists:staff,id'],
            'date'          => ['required', 'date'],
            'check_in'      => ['nullable', 'date_format:H:i'],
            'check_out'     => ['nullable', 'date_format:H:i', 'after_or_equal:check_in'],
            'status'        => ['required', Rule::in(['present','absent','late','half_day','leave','remote'])],
            'work_location' => ['required', Rule::in(['office','remote','hybrid','field'])],
            'notes'         => ['nullable', 'string'],
        ]);

        Attendance::updateOrCreate(
            ['staff_id' => $data['staff_id'], 'date' => $data['date']],
            $data + ['approved_by_id' => $request->user()?->id],
        );

        return back()->with('success', 'Attendance recorded.');
    }

    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        $data = $request->validate([
            'check_in'      => ['nullable', 'date_format:H:i'],
            'check_out'     => ['nullable', 'date_format:H:i', 'after_or_equal:check_in'],
            'status'        => ['required', Rule::in(['present','absent','late','half_day','leave','remote'])],
            'work_location' => ['required', Rule::in(['office','remote','hybrid','field'])],
            'notes'         => ['nullable', 'string'],
        ]);

        $attendance->update($data + ['approved_by_id' => $request->user()?->id]);

        return back()->with('success', 'Attendance updated.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        $attendance->delete();
        return back()->with('success', 'Attendance row removed.');
    }
}
