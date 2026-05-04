<?php

namespace App\Services;

use App\Models\CommunicationMessage;
use App\Models\Payment;
use App\Models\Staff;
use App\Models\StaffActivity;
use App\Models\Task;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductivityReportService
{
    /**
     * @return array{rows:Collection, totals:array}
     */
    public function build(\DateTimeInterface $from, \DateTimeInterface $to, ?int $brandId = null): array
    {
        $fromDate = $from->format('Y-m-d');
        $toDate   = $to->format('Y-m-d');

        $staff = Staff::query()
            ->where('status', 'active')
            ->whereNotNull('user_id')
            ->with(['user:id,name', 'department:id,name'])
            ->get(['id','user_id','full_name','position','department_id']);

        // Per-staff aggregates (one query per metric, keyed by staff_id / user_id).
        $hours = StaffActivity::query()
            ->whereBetween('activity_date', [$fromDate, $toDate])
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->select('staff_id', DB::raw('SUM(hours_logged) as total_hours'),
                                 DB::raw('COUNT(*) as entries'),
                                 DB::raw('AVG(performance_rating) as avg_rating'))
            ->whereNotNull('staff_id')
            ->groupBy('staff_id')->get()->keyBy('staff_id');

        $tasksDone = Task::query()
            ->withoutGlobalScopes()
            ->whereBetween('updated_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
            ->where('status', 'completed')
            ->whereNotNull('assigned_to_id')
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->select('assigned_to_id', DB::raw('COUNT(*) as done'))
            ->groupBy('assigned_to_id')->get()->keyBy('assigned_to_id');

        $comms = CommunicationMessage::query()
            ->withoutGlobalScopes()
            ->whereBetween('created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
            ->where('direction', 'out')
            ->whereNotNull('user_id')
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->select('user_id', DB::raw('COUNT(*) as sent'))
            ->groupBy('user_id')->get()->keyBy('user_id');

        $payments = Payment::query()
            ->whereBetween('payment_date', [$fromDate, $toDate])
            ->whereNotNull('received_by_id')
            ->where('status', 'confirmed')
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->select('received_by_id', DB::raw('COUNT(*) as count'),
                                       DB::raw('SUM(amount) as amount'))
            ->groupBy('received_by_id')->get()->keyBy('received_by_id');

        $rows = $staff->map(function ($s) use ($hours, $tasksDone, $comms, $payments) {
            $h = $hours->get($s->id);
            $t = $tasksDone->get($s->user_id);
            $c = $comms->get($s->user_id);
            $p = $payments->get($s->user_id);

            $hoursVal = (float) ($h?->total_hours ?? 0);
            $score    = (int) round(
                ($hoursVal * 5)
                + ((int) ($t?->done ?? 0) * 4)
                + ((int) ($c?->sent ?? 0) * 1)
                + (((float) ($p?->amount ?? 0)) / 100000)  // 1 point per 100k TZS received
            );

            return [
                'staff'      => $s,
                'hours'      => $hoursVal,
                'entries'    => (int) ($h?->entries ?? 0),
                'avg_rating' => $h?->avg_rating !== null ? round((float) $h->avg_rating, 1) : null,
                'tasks_done' => (int) ($t?->done ?? 0),
                'comms_sent' => (int) ($c?->sent ?? 0),
                'pay_count'  => (int) ($p?->count ?? 0),
                'pay_amount' => (float) ($p?->amount ?? 0),
                'score'      => $score,
            ];
        })->sortByDesc('score')->values();

        $totals = [
            'staff'      => $rows->count(),
            'hours'      => (float) $rows->sum('hours'),
            'tasks_done' => (int) $rows->sum('tasks_done'),
            'comms_sent' => (int) $rows->sum('comms_sent'),
            'pay_amount' => (float) $rows->sum('pay_amount'),
        ];

        return ['rows' => $rows, 'totals' => $totals];
    }
}
