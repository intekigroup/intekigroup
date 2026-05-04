<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffRequest;
use App\Models\Attendance;
use App\Models\Brand;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Staff;
use App\Models\StaffAdvance;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $q          = trim((string) $request->query('q', ''));
        $department = $request->query('department_id');
        $status     = $request->query('status');
        $brandId    = $request->query('brand_id');

        $staff = Staff::query()
            ->with(['department:id,name', 'brands:id,name,color', 'user:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('full_name', 'like', "%{$q}%")
                  ->orWhere('staff_code', 'like', "%{$q}%")
                  ->orWhere('phone', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            }))
            ->when($department, fn ($qb, $d) => $qb->where('department_id', $d))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->when($brandId, fn ($qb, $bid) => $qb->whereHas('brands', fn ($b) => $b->where('brands.id', $bid)))
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'count'      => Staff::count(),
            'active'     => Staff::where('status', 'active')->count(),
            'on_leave'   => Staff::where('status', 'on_leave')->count(),
            'payroll'    => (float) Staff::where('status', 'active')->sum('basic_salary'),
        ];

        return view('hrm.index', [
            'staff'       => $staff,
            'departments' => Department::where('is_active', true)->orderBy('name')->get(['id','name']),
            'brands'      => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'     => compact('q', 'department', 'status', 'brandId'),
            'totals'      => $totals,
        ]);
    }

    public function create(): View
    {
        $staff = new Staff([
            'employment_type' => 'full_time',
            'work_mode'       => 'office',
            'salary_type'     => 'monthly',
            'payment_method'  => 'bank',
            'status'          => 'active',
            'joining_date'    => Carbon::today()->toDateString(),
            'basic_salary'    => 0,
        ]);

        return view('hrm.staff.form', $this->formData($staff, []));
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $brandIds = $data['brand_ids'];
        unset($data['brand_ids']);

        $data['staff_code'] = $this->nextStaffCode();
        $staff = Staff::create($data);
        $staff->brands()->sync($brandIds);

        return redirect()
            ->route('hrm.staff.show', $staff)
            ->with('success', "Staff {$staff->full_name} created.");
    }

    public function show(Staff $staff): View
    {
        $staff->load(['department:id,name', 'brands:id,name,color', 'supervisor:id,full_name', 'user:id,name,email']);

        $today = Carbon::today();
        $thisMonth = $today->copy()->startOfMonth();

        $attendance = Attendance::where('staff_id', $staff->id)
            ->where('date', '>=', $thisMonth)
            ->orderByDesc('date')
            ->limit(31)
            ->get();

        $leaves = LeaveRequest::where('staff_id', $staff->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $advances = StaffAdvance::where('staff_id', $staff->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $stats = [
            'present_this_month' => $attendance->whereIn('status', ['present','remote','late'])->count(),
            'absent_this_month'  => $attendance->where('status', 'absent')->count(),
            'leaves_pending'     => $leaves->where('status', 'pending')->count(),
            'advances_outstanding' => (float) StaffAdvance::where('staff_id', $staff->id)
                ->whereIn('status', ['approved','paid'])
                ->sum('outstanding'),
        ];

        return view('hrm.staff.show', [
            'staff'      => $staff,
            'attendance' => $attendance,
            'leaves'     => $leaves,
            'advances'   => $advances,
            'stats'      => $stats,
        ]);
    }

    public function edit(Staff $staff): View
    {
        $brandIds = $staff->brands()->pluck('brands.id')->all();
        return view('hrm.staff.form', $this->formData($staff, $brandIds));
    }

    public function update(StaffRequest $request, Staff $staff): RedirectResponse
    {
        $data = $request->validated();
        $brandIds = $data['brand_ids'];
        unset($data['brand_ids']);

        $staff->update($data);
        $staff->brands()->sync($brandIds);

        return redirect()
            ->route('hrm.staff.show', $staff)
            ->with('success', "Staff {$staff->full_name} updated.");
    }

    public function destroy(Staff $staff): RedirectResponse
    {
        $name = $staff->full_name;
        $staff->delete();
        return redirect()->route('hrm.index')->with('success', "{$name} archived.");
    }

    private function formData(Staff $staff, array $selectedBrands): array
    {
        return [
            'staff'          => $staff,
            'departments'    => Department::where('is_active', true)->orderBy('name')->get(['id','name']),
            'brands'         => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'supervisors'    => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name']),
            'users'          => User::where('status', 'active')->orderBy('name')->get(['id','name','email']),
            'selectedBrands' => $selectedBrands,
        ];
    }

    private function nextStaffCode(): string
    {
        $next = (int) (Staff::withTrashed()->max('id') ?? 0) + 1;
        return 'STF-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
