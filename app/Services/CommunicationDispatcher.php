<?php

namespace App\Services;

use App\Mail\CommunicationMail;
use App\Models\CommunicationMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\App;

class CommunicationDispatcher
{
    /**
     * Attempt to send the message via its channel. Updates status + sent_at + error_reason.
     * Returns true if sent (or marked sent for non-deliverable channels), false on error.
     */
    public function send(CommunicationMessage $msg): bool
    {
        if (! in_array($msg->status, ['queued','failed'], true)) {
            return false;
        }

        try {
            switch ($msg->channel) {
                case 'email':
                    if (! $msg->recipient || ! filter_var($msg->recipient, FILTER_VALIDATE_EMAIL)) {
                        return $this->fail($msg, 'Invalid email recipient.');
                    }
                    Mail::to($msg->recipient)->send(new CommunicationMail($msg));
                    return $this->markSent($msg);

                case 'whatsapp':
                    if (! $msg->recipient) {
                        return $this->fail($msg, 'WhatsApp recipient missing.');
                    }
                    $wa = App::make(WhatsAppCloudClient::class);
                    if ($wa->isConfigured()) {
                        $r = $this->sendWhatsApp($wa, $msg);
                        if ($r['ok']) {
                            return $this->markSent($msg, providerId: $r['provider_id']);
                        }
                        $err = $r['raw']['error']['message'] ?? ('HTTP ' . $r['status_code']);
                        return $this->fail($msg, 'WhatsApp Cloud API error: ' . $err);
                    }
                    Log::channel(config('logging.default'))->info('comm.outbound.whatsapp.unconfigured', [
                        'recipient' => $msg->recipient, 'message' => $msg->id, 'body_len' => strlen((string) $msg->body),
                    ]);
                    return $this->markSent($msg);

                case 'sms':
                    if (! $msg->recipient) {
                        return $this->fail($msg, 'SMS recipient missing.');
                    }
                    $sms = App::make(NextSmsClient::class);
                    if ($sms->isConfigured()) {
                        $r = $sms->sendText($msg->recipient, (string) $msg->body);
                        if ($r['ok']) {
                            return $this->markSent($msg,
                                providerId: $r['provider_id'],
                                providerStatus: $r['provider_status']);
                        }
                        $err = $r['raw']['error']['message']
                             ?? ($r['raw']['message'] ?? ('HTTP ' . $r['status_code']));
                        return $this->fail($msg, 'NextSMS error: ' . $err);
                    }
                    Log::channel(config('logging.default'))->info('comm.outbound.sms.unconfigured', [
                        'recipient' => $msg->recipient, 'message' => $msg->id, 'body_len' => strlen((string) $msg->body),
                    ]);
                    return $this->markSent($msg);

                case 'call':
                case 'internal':
                    // Internal-only / phone calls are logged in app — no outbound delivery needed.
                    return $this->markSent($msg);
            }
        } catch (\Throwable $e) {
            return $this->fail($msg, substr($e->getMessage(), 0, 1000));
        }

        return $this->fail($msg, 'Unknown channel.');
    }

    /**
     * Branch on the saved interactive payload (if any) so a single CommunicationMessage row
     * can carry text, template, buttons, list, or media outbound — all routed via Cloud API.
     */
    private function sendWhatsApp(WhatsAppCloudClient $wa, CommunicationMessage $msg): array
    {
        $i = $msg->interactive ?? null;
        $kind = $i['kind'] ?? ($msg->template ? 'template' : 'text');

        return match ($kind) {
            'template' => $wa->sendTemplate(
                $msg->recipient,
                (string) $msg->template,
                (string) ($i['lang'] ?? 'en'),
                (array)  ($i['vars'] ?? []),
            ),
            'buttons' => $wa->sendButtons(
                $msg->recipient,
                (string) ($i['body'] ?? $msg->body),
                (array)  ($i['buttons'] ?? []),
                $i['header'] ?? null,
                $i['footer'] ?? null,
            ),
            'list' => $wa->sendList(
                $msg->recipient,
                (string) ($i['body'] ?? $msg->body),
                (string) ($i['button'] ?? 'Choose'),
                (array)  ($i['sections'] ?? []),
                $i['header'] ?? null,
                $i['footer'] ?? null,
            ),
            'media' => $wa->sendMedia(
                $msg->recipient,
                (string) ($i['type'] ?? 'image'),
                (string) ($i['link'] ?? ''),
                $i['caption'] ?? $msg->body,
                $i['filename'] ?? null,
            ),
            default => $wa->sendText($msg->recipient, (string) $msg->body),
        };
    }

    private function markSent(CommunicationMessage $msg, ?string $providerId = null, ?string $providerStatus = null): bool
    {
        $msg->forceFill([
            'status'              => 'sent',
            'sent_at'             => $msg->sent_at ?: now(),
            'error_reason'        => null,
            'provider_message_id' => $providerId ?: $msg->provider_message_id,
            'provider_status'     => $providerStatus ?: $msg->provider_status,
        ])->save();
        return true;
    }

    private function fail(CommunicationMessage $msg, string $reason): bool
    {
        $msg->forceFill([
            'status'       => 'failed',
            'error_reason' => $reason,
        ])->save();
        return false;
    }
}
