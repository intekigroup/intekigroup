<?php

namespace App\Services;

use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\Invoice;
use App\Models\PrintingJob;
use App\Models\Receipt;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;

/**
 * Proactive WhatsApp pushes via approved Meta templates.
 *
 * Each method composes vars + recipient + opt-in checks, then queues a CommunicationMessage
 * routed through CommunicationDispatcher → WhatsAppCloudClient::sendTemplate().
 *
 * If a brand has no recipient or the template is disabled, returns null silently (no error).
 */
class WhatsAppTemplateService
{
    public function __construct(private CommunicationDispatcher $dispatcher) {}

    /** Convenience: brand opted in + template enabled in settings + client not opted out. */
    private function canSend(string $templateKey, ?Client $client): bool
    {
        if (! (bool) Setting::get('whatsapp', 'enabled', false)) return false;
        if (! (bool) Setting::get('wa_template', $templateKey . ':enabled', true)) return false;
        if ($client) {
            if ($client->do_not_contact) return false;
            if (! $client->allow_whatsapp_marketing && $templateKey === 'invoice_ready') return false;
            if ((string) Setting::get('client_opt_out', 'whatsapp:client:' . $client->id, '0') === '1') return false;
        }
        return true;
    }

    private function recipient(?Client $client): ?string
    {
        if (! $client) return null;
        return $client->whatsapp ?: $client->phone ?: null;
    }

    /** template name configured per key (allows users to point our slot at their approved template). */
    private function templateName(string $key, string $default): string
    {
        return (string) (Setting::get('wa_template', $key . ':name', $default) ?: $default);
    }

    private function lang(string $key): string
    {
        return (string) (Setting::get('wa_template', $key . ':lang', 'en') ?: 'en');
    }

    public function sendInvoiceIssued(Invoice $invoice): ?CommunicationMessage
    {
        $client = $invoice->client;
        if (! $this->canSend('invoice_ready', $client)) return null;
        $to = $this->recipient($client);
        if (! $to) return null;

        $vars = [
            $client->name ?? 'Customer',
            $invoice->number,
            $invoice->currency . ' ' . number_format((float) $invoice->grand_total, 2),
            route('public.invoice', ['token' => $invoice->public_token]),
        ];
        return $this->push('invoice_ready', $invoice->brand_id, $client?->id, $to, $vars, $invoice);
    }

    public function sendPaymentReceived(Receipt $receipt): ?CommunicationMessage
    {
        $client = $receipt->client;
        if (! $this->canSend('payment_received', $client)) return null;
        $to = $this->recipient($client);
        if (! $to) return null;

        $bal = $receipt->invoice ? (float) $receipt->invoice->balance : 0;
        $vars = [
            $client->name ?? 'Customer',
            'TZS ' . number_format((float) $receipt->amount, 2),
            $receipt->invoice?->number ?? $receipt->number,
            'TZS ' . number_format($bal, 2),
            route('public.receipt', ['token' => $receipt->public_token]),
        ];
        return $this->push('payment_received', $receipt->brand_id, $client?->id, $to, $vars, $receipt);
    }

    public function sendJobReady(PrintingJob $job): ?CommunicationMessage
    {
        $client = $job->client;
        if (! $this->canSend('job_ready', $client)) return null;
        $to = $this->recipient($client);
        if (! $to) return null;

        $vars = [
            $client->name ?? 'Customer',
            $job->number,
            $job->title ?? '',
        ];
        return $this->push('job_ready', $job->brand_id, $client?->id, $to, $vars, $job);
    }

    private function push(string $templateKey, ?int $brandId, ?int $clientId, string $to, array $vars, $related): ?CommunicationMessage
    {
        try {
            $msg = CommunicationMessage::create([
                'brand_id'     => $brandId,
                'client_id'    => $clientId,
                'related_type' => $related ? $related::class : null,
                'related_id'   => $related?->getKey(),
                'channel'      => 'whatsapp',
                'direction'    => 'out',
                'recipient'    => $to,
                'template'     => $this->templateName($templateKey, $templateKey),
                'subject'      => 'Template: ' . $templateKey,
                'body'         => '[template] ' . $templateKey . ' ' . implode(' | ', $vars),
                'message_type' => $templateKey === 'invoice_ready' ? 'announcement' : 'reminder',
                'status'       => 'queued',
                'interactive'  => [
                    'kind' => 'template',
                    'lang' => $this->lang($templateKey),
                    'vars' => $vars,
                ],
            ]);
            $this->dispatcher->send($msg);
            return $msg;
        } catch (\Throwable $e) {
            Log::warning('wa.template.failed', ['template' => $templateKey, 'err' => $e->getMessage()]);
            return null;
        }
    }
}
