<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffActivityRequest;
use App\Models\Brand;
use App\Models\Staff;
use App\Models\StaffActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityController extends Controller
{
    private const STATUSES = [
        'draft'     => 'Draft',
        'submitted' => 'Submitted',
        'reviewed'  => 'Reviewed',
        'approved'  => 'Approved',
        'returned'  => 'Returned',
        'rejected'  => 'Rejected',
        'locked'    => 'Locked',
    ];

    private const TYPES = [
        'design'                => 'Design',
        'development'           => 'Development',
        'printing_production'   => 'Printing production',
        'installation'          => 'Installation',
        'invitepro_op'          => 'InvitePro ops',
        'subscription_support'  => 'Subscription support',
        'video_production'      => 'Video production',
        'finance'               => 'Finance',
        'hr_admin'              => 'HR / admin',
        'meeting'               => 'Meeting',
        'training'              => 'Training',
        'delivery'              => 'Delivery',
        'research'              => 'Research',
        'maintenance'           => 'Maintenance',
        'other'                 => 'Other',
    ];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $staffId = $request->query('staff_id');
        $type    = $request->query('type');
        $status  = $request->query('status');
        $date    = $request->query('date');

        $activities = StaffActivity::query()
            ->with(['staff:id,full_name,staff_code', 'brand:id,name,color', 'reviewedBy:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                  ->orWhere('summary', 'like', "%{$q}%");
            }))
            ->when($staffId, fn ($qb, $sid) => $qb->where('staff_id', $sid))
            ->when($type, fn ($qb, $t) => $qb->where('activity_type', $t))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->when($date, fn ($qb, $d) => $qb->whereDate('activity_date', $d))
            ->latest('activity_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'count'      => StaffActivity::count(),
            'submitted'  => StaffActivity::where('status', 'submitted')->count(),
            'support'    => StaffActivity::where('support_needed', true)->whereIn('status', ['submitted','reviewed'])->count(),
            'hours_week' => (float) StaffActivity::where('activity_date', '>=', Carbon::today()->startOfWeek())->sum('hours_logged'),
        ];

        return view('activities.index', [
            'activities' => $activities,
            'staff'      => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name']),
            'filters'    => compact('q', 'staffId', 'type', 'status', 'date'),
            'statuses'   => self::STATUSES,
            'types'      => self::TYPES,
            'totals'     => $totals,
        ]);
    }

    public function create(Request $request): View
    {
        $userStaff = Staff::where('user_id', $request->user()?->id)->first();

        $activity = new StaffActivity([
            'staff_id'      => $userStaff?->id,
            'user_id'       => $request->user()?->id,
            'activity_date' => Carbon::today()->toDateString(),
            'activity_type' => 'design',
            'work_location' => 'office',
            'status'        => 'draft',
            'hours_logged'  => 0,
        ]);

        return view('activities.form', $this->formData($activity));
    }

    public function store(StaffActivityRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['number']  = $this->nextNumber();
        $data['user_id'] = $request->user()?->id;

        if ($data['status'] === 'submitted') {
            $data['submitted_at'] = now();
        }

        $activity = StaffActivity::create($data);

        return redirect()
            ->route('activities.show', $activity)
            ->with('success', "Activity {$activity->number} " . ($data['status'] === 'submitted' ? 'submitted.' : 'saved as draft.'));
    }

    public function show(StaffActivity $activity): View
    {
        $activity->load(['staff:id,full_name,staff_code,position', 'brand', 'user:id,name', 'reviewedBy:id,name']);

        return view('activities.show', [
            'activity' => $activity,
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
        ]);
    }

    public function edit(StaffActivity $activity): View
    {
        if (in_array($activity->status, ['approved','locked'])) {
            return redirect()->route('activities.show', $activity)
                ->withErrors(['status' => 'Approved or locked activities cannot be edited.']);
        }
        return view('activities.form', $this->formData($activity));
    }

    public function update(StaffActivityRequest $request, StaffActivity $activity): RedirectResponse
    {
        if (in_array($activity->status, ['approved','locked'])) {
            return back()->with('error', 'Approved or locked activities cannot be edited.');
        }

        $data = $request->validated();

        if ($data['status'] === 'submitted' && $activity->status !== 'submitted') {
            $data['submitted_at'] = now();
        }

        $activity->update($data);

        return redirect()
            ->route('activities.show', $activity)
            ->with('success', "Activity {$activity->number} updated.");
    }

    public function review(Request $request, StaffActivity $activity): RedirectResponse
    {
        $data = $request->validate([
            'decision'           => ['required', Rule::in(['approved','returned','rejected'])],
            'review_comment'     => ['nullable', 'string', 'max:1000'],
            'performance_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        if ($activity->status !== 'submitted') {
            return back()->with('error', 'Only submitted activities can be reviewed. Already-decided activities cannot be re-reviewed.');
        }

        $activity->update([
            'status'             => $data['decision'],
            'review_comment'     => $data['review_comment'] ?? null,
            'performance_rating' => $data['performance_rating'] ?? null,
            'reviewed_by_id'     => $request->user()?->id,
            'reviewed_at'        => now(),
        ]);

        return back()->with('success', "Activity marked {$data['decision']}.");
    }

    public function destroy(StaffActivity $activity): RedirectResponse
    {
        if (in_array($activity->status, ['approved','locked'])) {
            return back()->with('error', 'Approved or locked activities cannot be deleted.');
        }

        $number = $activity->number;
        $activity->delete();

        return redirect()->route('activities.index')->with('success', "Activity {$number} deleted.");
    }

    private function formData(StaffActivity $activity): array
    {
        return [
            'activity' => $activity,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'staff'    => Staff::where('status', 'active')->orderBy('full_name')->get(['id','full_name','staff_code']),
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
        ];
    }

    private function nextNumber(): string
    {
        $year = date('Y');
        $count = StaffActivity::whereYear('created_at', $year)->count() + 1;
        return 'ACT-' . $year . '-' . str_pad((string) $count, 5, '0', STR_PAD_LEFT);
    }
}
