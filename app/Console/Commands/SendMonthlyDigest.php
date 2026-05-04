<?php

namespace App\Console\Commands;

use App\Mail\MonthlyDigestMail;
use App\Models\Setting;
use App\Services\MonthlyDigestService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class SendMonthlyDigest extends Command
{
    protected $signature = 'reports:send-monthly-digest
                            {--month= : YYYY-MM, defaults to last month}
                            {--to= : Override recipient list (comma-separated)}
                            {--dry-run : Build but do not send}';

    protected $description = 'Send the prior-month KPI snapshot email to the leadership team';

    public function handle(MonthlyDigestService $svc): int
    {
        $monthStart = $this->option('month')
            ? Carbon::parse($this->option('month') . '-01')->startOfMonth()
            : Carbon::today()->subMonthNoOverflow()->startOfMonth();

        $digest = $svc->build($monthStart);

        $recipients = array_filter(array_map('trim',
            explode(',', $this->option('to') ?: (string) Setting::get('digest', 'recipients', ''))));

        $this->info("Building digest for {$digest['month_label']} (rev=" . number_format($digest['pnl']['totals']['revenue'])
            . ', net=' . number_format($digest['pnl']['net_total']) . ')');

        if (empty($recipients)) {
            $this->warn('No recipients configured (settings.digest.recipients). Skipping send.');
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info('[dry-run] Would send to: ' . implode(', ', $recipients));
            return self::SUCCESS;
        }

        Mail::to($recipients)->send(new MonthlyDigestMail($digest));
        $this->info('Digest sent to ' . count($recipients) . ' recipient(s): ' . implode(', ', $recipients));
        return self::SUCCESS;
    }
}
