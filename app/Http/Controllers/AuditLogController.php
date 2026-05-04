<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $userId  = $request->query('user_id');
        $module  = $request->query('module');
        $action  = $request->query('action');
        $subject = $request->query('subject_type');
        $from    = $request->query('from');
        $to      = $request->query('to');

        $logs = AuditLog::query()
            ->with(['user:id,name'])
            ->when($userId,  fn ($q, $u) => $q->where('user_id', $u))
            ->when($module,  fn ($q, $m) => $q->where('module', $m))
            ->when($action,  fn ($q, $a) => $q->where('action', $a))
            ->when($subject, fn ($q, $s) => $q->where('subject_type', $s))
            ->when($from,    fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($to,      fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $modules  = AuditLog::query()->select('module')->distinct()->whereNotNull('module')->orderBy('module')->pluck('module');
        $actions  = AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');
        $subjects = AuditLog::query()->select('subject_type')->distinct()->whereNotNull('subject_type')->orderBy('subject_type')->pluck('subject_type');

        $kpis = [
            'total_today'   => AuditLog::whereDate('created_at', now()->toDateString())->count(),
            'total_week'    => AuditLog::where('created_at', '>=', now()->subDays(7))->count(),
            'unique_users'  => AuditLog::where('created_at', '>=', now()->subDays(7))->distinct('user_id')->count('user_id'),
            'top_modules'   => AuditLog::select('module', DB::raw('COUNT(*) as c'))
                                ->where('created_at', '>=', now()->subDays(7))
                                ->whereNotNull('module')
                                ->groupBy('module')
                                ->orderByDesc('c')->limit(5)->get(),
        ];

        return view('audit.index', [
            'logs'     => $logs,
            'users'    => User::orderBy('name')->get(['id','name']),
            'modules'  => $modules,
            'actions'  => $actions,
            'subjects' => $subjects,
            'kpis'     => $kpis,
            'filters'  => compact('userId','module','action','subject','from','to'),
        ]);
    }
}
