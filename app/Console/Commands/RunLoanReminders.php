<?php

namespace App\Console\Commands;

use App\Models\CommunicationMessage;
use App\Models\Loan;
use App\Models\LoanSchedule;
use App\Models\Setting;
use App\Services\CommunicationDispatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RunLoanReminders extends Command
{
    protected $signature = 'loans:run-reminders
                            {--dry-run : Report what would happen without sending}
                            {--days= : Override reminder lookahead window (days)}
                            {--to= : Override recipient MSISDN}';

    protected $description = 'Flip past-due loan installments to overdue and SMS a daily reminder of upcoming installments';

    public function handle(CommunicationDispatcher $dispatcher): int
    {
        $today = Carbon::today();
        $dry   = (bool) $this->option('dry-run');

        // 1. Flip newly past-due schedules to 'overdue'
        $flipped = LoanSchedule::query()
            ->whereIn('status', ['pending','partial'])
            ->whereDate('due_date', '<', $today->toDateString())
            ->whereRaw('paid_amount < total_due')
            ->get();

        if ($flipped->isNotEmpty()) {
            $this->info(($dry ? '[dry-run] ' : '') . "Flipping {$flipped->count()} past-due schedule(s) to overdue.");
            if (! $dry) {
                LoanSchedule::whereIn('id', $flipped->pluck('id'))->update(['status' => 'overdue']);
            }
        }

        // 2. Read settings
        $cfg = [
            'enabled' => (bool)   Setting::get('loan_reminders', 'enabled', true),
            'days'    => (int)    ($this->option('days') ?: Setting::get('loan_reminders', 'days', 3)),
            'to'      => (string) ($this->option('to')   ?: Setting::get('loan_reminders', 'to', '')),
        ];

        if (! $cfg['enabled']) {
            $this->info('Loan reminders disabled in settings — only flips were applied.');
            return self::SUCCESS;
        }
        if (! $cfg['to']) {
            $this->warn('No reminder recipient set (settings.loan_reminders.to). Skipping send.');
            return self::SUCCESS;
        }

        // 3. Find installments due in the upcoming window OR already overdue
        $cutoff = $today->copy()->addDays($cfg['days']);
        $due = LoanSchedule::query()
            ->whereIn('status', ['pending','partial','overdue'])
            ->whereDate('due_date', '<=', $cutoff->toDateString())
            ->whereRaw('paid_amount < total_due')
            ->with('loan:id,number,lender_name,balance,brand_id')
            ->orderBy('due_date')
            ->get();

        if ($due->isEmpty()) {
            $this->info('No installments need reminders today.');
            return self::SUCCESS;
        }

        // 4. Idempotent dedupe — store last-run date in settings
        $todayKey   = $today->toDateString();
        $lastRunKey = (string) Setting::get('loan_reminders', 'last_run', '');
        if ($lastRunKey === $todayKey && ! $dry && ! $this->option('days') && ! $this->option('to')) {
            $this->info("Reminders already sent today ({$todayKey}). Use --dry-run to preview again.");
            return self::SUCCESS;
        }

        // 5. Build digest body
        $lines = ["Loan reminder · {$todayKey}", ''];
        $totalDue = 0.0;
        foreach ($due as $s) {
            $remaining = max(0, (float) $s->total_due - (float) $s->paid_amount);
            $totalDue += $remaining;
            $lines[] = sprintf('• %s #%d %s · TZS %s (%s)',
                $s->loan->number,
                $s->installment_no,
                $s->due_date->format('d M'),
                number_format($remaining),
                $s->status === 'overdue' ? 'OVERDUE' : 'due',
            );
        }
        $lines[] = '';
        $lines[] = 'Total: TZS ' . number_format($totalDue);
        $body = implode("\n", $lines);

        $this->line('Body preview:');
        $this->line($body);

        if ($dry) {
            $this->info('[dry-run] complete · would have sent to ' . $cfg['to']);
            return self::SUCCESS;
        }

        // 6. Create the comm message + dispatch (brand_id is NOT NULL — pick first active brand)
        $brandId = (int) (\App\Models\Brand::where('is_active', true)->orderBy('sort_order')->value('id') ?? 0);
        $msg = DB::transaction(function () use ($cfg, $body, $brandId) {
            return CommunicationMessage::create([
                'brand_id'     => $brandId,
                'channel'      => 'sms',
                'direction'    => 'out',
                'recipient'    => $cfg['to'],
                'message_type' => 'reminder',
                'subject'      => 'Loan reminder',
                'body'         => $body,
                'status'       => 'queued',
            ]);
        });

        $ok = $dispatcher->send($msg);
        $msg->refresh();

        if ($ok) {
            Setting::put('loan_reminders', 'last_run', $todayKey);
            $this->info("Reminder sent → {$cfg['to']} · provider_id=" . ($msg->provider_message_id ?? 'n/a'));
        } else {
            $this->error('Send failed: ' . ($msg->error_reason ?? 'unknown'));
        }

        return self::SUCCESS;
    }
}
