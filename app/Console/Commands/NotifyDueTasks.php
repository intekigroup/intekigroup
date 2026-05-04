<?php

namespace App\Console\Commands;

use App\Models\AppNotification;
use App\Models\Task;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class NotifyDueTasks extends Command
{
    protected $signature = 'tasks:notify-due
                            {--dry-run : Show what would be notified without sending}
                            {--horizon-days=1 : Days ahead of today to consider "due soon"}';

    protected $description = 'Notify task assignees about tasks that are overdue or due within the horizon';

    public function handle(NotificationService $notif): int
    {
        $now     = Carbon::now();
        $today   = Carbon::today();
        $dry     = (bool) $this->option('dry-run');
        $horizon = max(0, (int) $this->option('horizon-days'));
        $cutoff  = $today->copy()->addDays($horizon);

        $tasks = Task::query()
            ->withoutGlobalScopes()
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $cutoff)
            ->get(['id', 'title', 'priority', 'due_date', 'status', 'assigned_to_id', 'created_by_id']);

        $alreadyNotified = function (int $taskId) use ($now) {
            return AppNotification::where('subject_type', Task::class)
                ->where('subject_id', $taskId)
                ->where('type', 'task.due')
                ->where('created_at', '>=', $now->copy()->subDay())
                ->exists();
        };

        $sent = 0;
        $this->info(($dry ? '[dry-run] ' : '') . "Found {$tasks->count()} task(s) due by {$cutoff->toDateString()}.");

        foreach ($tasks as $t) {
            if ($alreadyNotified($t->id)) {
                $this->line("  · #{$t->id} skipped (already nudged today)");
                continue;
            }

            $audienceId = $t->assigned_to_id ?: $t->created_by_id;
            if (! $audienceId) {
                $this->line("  · #{$t->id} skipped (no assignee or creator)");
                continue;
            }

            $overdue = $t->due_date->lt($today);
            $title   = ($overdue ? 'Overdue task: ' : 'Task due soon: ') . $t->title;
            $body    = 'Priority: ' . ($t->priority ?? 'normal') . ' · due ' . $t->due_date->format('Y-m-d')
                . ($t->assigned_to_id ? '' : ' · unassigned');
            $link    = route('tasks.show', $t);

            $this->line(($dry ? '[dry-run] ' : '') . "→ #{$t->id} {$t->title} (due {$t->due_date->toDateString()}) → user #{$audienceId}");

            if ($dry) continue;
            $notif->push($audienceId, 'task.due', $title, $body, $link, $t);
            $sent++;
        }

        $this->info("Done. notifications sent={$sent}");
        return self::SUCCESS;
    }
}
