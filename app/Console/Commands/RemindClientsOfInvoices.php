<?php

namespace App\Console\Commands;

use App\Models\CommunicationMessage;
use App\Models\Invoice;
use App\Models\Setting;
use App\Services\CommunicationDispatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class RemindClientsOfInvoices extends Command
{
    protected $signature = 'invoices:remind-clients
                            {--dry-run : Report what would happen without sending}
                            {--days= : Override lookahead window (days). Overdue invoices always included.}
                            {--brand= : Limit to one brand id}';

    protected $description = 'Send WhatsApp/SMS reminders to clients for invoices that are overdue or due soon';

    public function handle(CommunicationDispatcher $dispatcher): int
    {
        $today = Carbon::today();
        $dry   = (bool) $this->option('dry-run');

        $cfg = [
            'enabled'         => (bool) Setting::get('invoice_reminders', 'enabled', true),
            'days'            => (int)  ($this->option('days') ?: Setting::get('invoice_reminders', 'days', 3)),
            'channel_pref'    => (string) Setting::get('invoice_reminders', 'channel_pref', 'whatsapp'), // whatsapp|sms
            'overdue_max_age' => (int)  Setting::get('invoice_reminders', 'overdue_max_age', 60), // stop nagging after N days
        ];

        if (! $cfg['enabled']) {
            $this->info('Invoice reminders disabled in settings.');
            return self::SUCCESS;
        }

        $cutoff = $today->copy()->addDays($cfg['days'])->toDateString();
        $oldest = $today->copy()->subDays($cfg['overdue_max_age'])->toDateString();

        $invoices = Invoice::query()
            ->whereIn('status', ['sent','viewed','partial','overdue','approved'])
            ->where('balance', '>', 0)
            ->whereDate('due_date', '<=', $cutoff)
            ->whereDate('due_date', '>=', $oldest)
            ->when($this->option('brand'), fn ($q, $b) => $q->where('brand_id', (int) $b))
            ->with(['brand:id,name,whatsapp_sender,sms_sender,payment_instructions',
                    'client:id,name,phone,whatsapp,allow_whatsapp_marketing,allow_sms_marketing,do_not_contact'])
            ->orderBy('due_date')
            ->get();

        if ($invoices->isEmpty()) {
            $this->info('No invoices need a reminder today.');
            return self::SUCCESS;
        }

        $sent = 0; $skipped = 0; $failed = 0;
        $todayKey = $today->toDateString();

        foreach ($invoices as $inv) {
            $client = $inv->client;
            if (! $client || $client->do_not_contact) { $skipped++; continue; }

            // Pick a channel given preferences + opt-ins.
            [$channel, $recipient] = $this->pickChannel($cfg['channel_pref'], $client);
            if (! $channel) { $skipped++; continue; }

            // Per-invoice per-day dedupe via template marker.
            $marker = 'invoice_reminder:' . $inv->id . ':' . $todayKey;
            $exists = CommunicationMessage::query()
                ->withoutGlobalScopes()
                ->where('template', $marker)
                ->exists();
            if ($exists) { $skipped++; continue; }

            $body = $this->buildBody($inv, $today);

            $this->line("→ {$inv->number} · {$client->name} · {$channel} → {$recipient}");

            if ($dry) {
                $this->line('  [dry-run] body: ' . str_replace("\n", ' ', $body));
                continue;
            }

            $msg = CommunicationMessage::create([
                'brand_id'     => $inv->brand_id,
                'client_id'    => $inv->client_id,
                'related_type' => Invoice::class,
                'related_id'   => $inv->id,
                'channel'      => $channel,
                'direction'    => 'out',
                'recipient'    => $recipient,
                'template'     => $marker,
                'message_type' => 'reminder',
                'subject'      => 'Invoice ' . $inv->number . ' reminder',
                'body'         => $body,
                'status'       => 'queued',
            ]);

            $ok = $dispatcher->send($msg);
            $msg->refresh();
            if ($ok) {
                $sent++;
                $this->line('  sent · provider_id=' . ($msg->provider_message_id ?? 'n/a'));
            } else {
                $failed++;
                $this->error('  failed · ' . ($msg->error_reason ?? 'unknown'));
            }
        }

        $this->info(($dry ? '[dry-run] ' : '') . "Done. queued={$invoices->count()} sent={$sent} skipped={$skipped} failed={$failed}");
        return self::SUCCESS;
    }

    /**
     * @return array{0:?string, 1:?string} [channel, recipient]
     */
    private function pickChannel(string $pref, $client): array
    {
        $tryWhats = function () use ($client) {
            if (! $client->allow_whatsapp_marketing) return [null, null];
            $r = $client->whatsapp ?: $client->phone;
            return $r ? ['whatsapp', $r] : [null, null];
        };
        $trySms = function () use ($client) {
            if (! $client->allow_sms_marketing) return [null, null];
            $r = $client->phone;
            return $r ? ['sms', $r] : [null, null];
        };

        if ($pref === 'whatsapp') {
            [$c, $r] = $tryWhats(); if ($c) return [$c, $r];
            return $trySms();
        }
        [$c, $r] = $trySms(); if ($c) return [$c, $r];
        return $tryWhats();
    }

    private function buildBody(Invoice $inv, Carbon $today): string
    {
        $brand = $inv->brand?->name ?? config('app.name');
        $due   = Carbon::parse($inv->due_date);
        $days  = (int) $today->diffInDays($due, false); // negative = overdue

        $lead = $days < 0
            ? "Hi " . ($inv->client?->name ?? 'there') . ", invoice {$inv->number} from {$brand} is " . abs($days) . " day(s) overdue."
            : "Hi " . ($inv->client?->name ?? 'there') . ", a friendly reminder that invoice {$inv->number} from {$brand} is due on " . $due->format('d M') . ($days === 0 ? ' (today)' : " (in {$days} day(s))") . ".";

        $balance = 'Outstanding: ' . $inv->currency . ' ' . number_format((float) $inv->balance, 2) . '.';
        $payInstr = $inv->payment_instructions ?: ($inv->brand?->payment_instructions ?: '');
        $payLine = $payInstr ? trim(preg_replace('/\s+/', ' ', $payInstr)) : '';

        $closer = 'Thank you for choosing ' . $brand . '.';
        return implode("\n\n", array_filter([$lead, $balance, $payLine, $closer]));
    }
}
