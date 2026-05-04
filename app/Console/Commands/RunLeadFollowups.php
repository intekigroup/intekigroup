<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class RunLeadFollowups extends Command
{
    protected $signature = 'leads:followup-reminders
                            {--dry-run : Show what would be notified without sending}
                            {--stale-days=3 : Days of inactivity before a status=new lead is flagged stale}';

    protected $description = 'Notify owners about due followups and auto-flag stale new leads';

    /** Statuses still considered "open" — we only nudge on these. */
    private const OPEN_STATUSES = ['new', 'contacted', 'quotation_needed', 'quotation_sent'];

    public function handle(NotificationService $notif): int
    {
        $now   = Carbon::now();
        $today = Carbon::today();
        $dry   = (bool) $this->option('dry-run');
        $staleDays = max(1, (int) $this->option('stale-days'));

        // Cohort A: explicit followups whose date has arrived.
        $dueFollowups = Lead::query()
            ->withoutGlobalScopes()
            ->whereIn('status', self::OPEN_STATUSES)
            ->whereNotNull('next_followup_at')
            ->where('next_followup_at', '<=', $now)
            ->get(['id','lead_code','name','phone','status','next_followup_at',
                   'assigned_user_id','brand_id','updated_at']);

        // Cohort B: status=new with no explicit followup AND no update in N days (cold).
        $stale = Lead::query()
            ->withoutGlobalScopes()
            ->where('status', 'new')
            ->whereNull('next_followup_at')
            ->where('updated_at', '<=', $now->copy()->subDays($staleDays))
            ->get(['id','lead_code','name','phone','status','next_followup_at',
                   'assigned_user_id','brand_id','updated_at']);

        // Idempotency: don't repeat notifications for the same lead within 24h.
        $alreadyNotified = function (int $leadId) use ($now) {
            return \App\Models\AppNotification::where('subject_type', Lead::class)
                ->where('subject_id', $leadId)
                ->where('type', 'task.due')
                ->where('created_at', '>=', $now->copy()->subDay())
                ->exists();
        };

        $sent = 0;

        $emit = function (Lead $lead, string $reason) use (&$sent, $notif, $dry, $alreadyNotified) {
            if ($alreadyNotified($lead->id)) {
                $this->line("  · {$lead->lead_code} skipped (already nudged today)");
                return;
            }
            $audience = $this->audienceFor($lead);
            $title = "Follow up: {$lead->name}";
            $body  = $reason . ($lead->phone ? " · {$lead->phone}" : '');
            $link  = route('leads.show', $lead);

            $this->line(($dry ? '[dry-run] ' : '') . "→ {$lead->lead_code} {$reason} → users=" . $audience->count());

            if ($dry) return;
            foreach ($audience as $u) {
                $notif->push($u, 'task.due', $title, $body, $link, $lead);
                $sent++;
            }
        };

        $this->info(($dry ? '[dry-run] ' : '') . "Cohort A: {$dueFollowups->count()} due followup(s).");
        foreach ($dueFollowups as $l) {
            $emit($l, "Followup due " . $l->next_followup_at?->diffForHumans());
        }

        $this->info(($dry ? '[dry-run] ' : '') . "Cohort B: {$stale->count()} stale new lead(s) (>= {$staleDays}d inactive).");
        foreach ($stale as $l) {
            $emit($l, "Cold lead — captured " . $l->updated_at?->diffForHumans() . ", still 'new'");
        }

        $this->info("Done. notifications sent={$sent}");
        return self::SUCCESS;
    }

    /** Assigned user wins; otherwise users with lead.edit on the lead's brand; otherwise empty. */
    private function audienceFor(Lead $lead)
    {
        if ($lead->assigned_user_id) {
            $u = User::find($lead->assigned_user_id);
            return $u ? collect([$u]) : collect();
        }
        return User::permission('lead.edit')
            ->whereHas('brands', fn ($b) => $lead->brand_id ? $b->where('brands.id', $lead->brand_id) : $b)
            ->get();
    }
}
