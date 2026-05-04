<?php

namespace App\Console\Commands;

use App\Models\Quotation;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ExpireQuotations extends Command
{
    protected $signature = 'quotations:expire
                            {--dry-run : Show what would change without writing}';

    protected $description = 'Flip open quotations whose valid_until has passed to status=expired and notify the preparer';

    /** Statuses considered "still open in the customer's hands". */
    private const OPEN_STATUSES = ['sent', 'viewed', 'approved'];

    public function handle(NotificationService $notif): int
    {
        $today = Carbon::today();
        $dry   = (bool) $this->option('dry-run');

        $quotes = Quotation::query()
            ->withoutGlobalScopes()
            ->whereIn('status', self::OPEN_STATUSES)
            ->whereNotNull('valid_until')
            ->whereDate('valid_until', '<', $today->toDateString())
            ->with('preparedBy:id,name,email')
            ->get();

        if ($quotes->isEmpty()) {
            $this->info('No open quotations are past their valid_until.');
            return self::SUCCESS;
        }

        $this->info(($dry ? '[dry-run] ' : '') . "Expiring {$quotes->count()} quotation(s).");

        foreach ($quotes as $q) {
            $this->line("  • {$q->number} (valid until {$q->valid_until?->toDateString()}, was {$q->status})");
            if ($dry) continue;

            $q->forceFill(['status' => 'expired'])->save();

            if ($q->prepared_by_id) {
                $notif->push(
                    $q->prepared_by_id,
                    'system',
                    "Quotation {$q->number} expired",
                    "Customer never accepted this quote (valid until " . $q->valid_until?->format('d M Y') . ").",
                    route('quotations.show', $q),
                    $q,
                );
            }
        }

        return self::SUCCESS;
    }
}
