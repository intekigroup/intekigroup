<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PurgeAuditLogs extends Command
{
    protected $signature = 'audit:purge
                            {--older-than=365 : Delete audit log rows older than N days}
                            {--dry-run : Report counts without deleting}';

    protected $description = 'Trim the audit_logs table — keeps the table from growing forever';

    public function handle(): int
    {
        $days = max(7, (int) $this->option('older-than'));   // never allow purging the last week
        $cutoff = Carbon::now()->subDays($days);

        $q = AuditLog::where('created_at', '<', $cutoff);
        $count = $q->count();

        if ($count === 0) {
            $this->info("Nothing to purge older than {$cutoff->toDateTimeString()}.");
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info("[dry-run] Would delete {$count} audit log row(s) older than {$cutoff->toDateTimeString()}.");
            return self::SUCCESS;
        }

        // Delete in batches so we don't lock the table for huge purges.
        $deleted = 0;
        do {
            $batch = AuditLog::where('created_at', '<', $cutoff)
                ->orderBy('id')
                ->limit(1000)
                ->delete();
            $deleted += $batch;
        } while ($batch === 1000);

        $this->info("Purged {$deleted} audit log row(s) older than {$cutoff->toDateString()}.");
        return self::SUCCESS;
    }
}
