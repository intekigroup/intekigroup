<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Services\ApprovalInboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalsController extends Controller
{
    public function index(Request $request, ApprovalInboxService $svc): View
    {
        $brandId = $request->query('brand_id');
        $kind    = $request->query('kind');

        $items = $svc->collect($brandId ? (int) $brandId : null, $kind ?: null);

        $kpis = [
            'total'       => $items->count(),
            'expense'     => $items->where('kind', 'expense')->count(),
            'payroll'     => $items->where('kind', 'payroll')->count(),
            'loan'        => $items->where('kind', 'loan')->count(),
            'amount_sum'  => (float) $items->sum('amount'),
            'overdue'     => $items->filter(fn ($i) => ($i['age_days'] ?? 0) > 0)->count(),
        ];

        return view('approvals.index', [
            'items'   => $items,
            'kpis'    => $kpis,
            'brands'  => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters' => compact('brandId','kind'),
        ]);
    }

    public function bulk(Request $request, ApprovalInboxService $svc): RedirectResponse
    {
        $data = $request->validate([
            'action'           => ['nullable', 'in:approve,reject'],
            'keys'             => ['required', 'array', 'min:1'],
            'keys.*'           => ['string', 'regex:/^(expense|payroll|loan):\d+$/'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);
        $action = $data['action'] ?? 'approve';

        // The route only enforces expense.approve. Filter out payroll/loan keys for users
        // without the matching permission so they can't escalate via the bulk endpoint.
        $user = $request->user();
        $allowedKeys = collect($data['keys'])->filter(function ($k) use ($user) {
            $kind = explode(':', $k, 2)[0];
            return match ($kind) {
                'expense' => $user?->can('expense.approve') ?? false,
                'payroll' => $user?->can('payroll.approve') ?? false,
                'loan'    => $user?->can('loan.approve')    ?? false,
                default   => false,
            };
        })->values()->all();

        if (empty($allowedKeys)) {
            return back()->with('error', "You don't have permission to act on any of the selected items.");
        }

        $skippedByPerm = count($data['keys']) - count($allowedKeys);

        if ($action === 'reject') {
            $reason = trim((string) ($data['rejection_reason'] ?? ''));
            if ($reason === '') {
                return back()->with('error', 'A rejection reason is required.');
            }
            $r = $svc->bulkReject($allowedKeys, $user?->id, $reason);
            $msg = "Bulk: rejected={$r['rejected']}, skipped={$r['skipped']}";
        } else {
            $r = $svc->bulkApprove($allowedKeys, $user?->id);
            $msg = "Bulk: approved={$r['approved']}, skipped={$r['skipped']}";
        }
        if ($skippedByPerm > 0) $msg .= ", denied-by-permission={$skippedByPerm}";

        return back()->with('success', $msg . '.');
    }
}
