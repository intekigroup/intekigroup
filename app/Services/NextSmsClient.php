<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * NextSMS API client (https://nextsms.co.tz).
 * Endpoints implemented:
 *   POST /api/sms/v1/text/single                      single recipient
 *   POST /api/sms/v1/text/multi                       multiple recipients, same body
 *   POST /api/sms/v1/text/single/scheduled            scheduled
 *   GET  /api/sms/v1/balance                          credit balance
 *   GET  /api/sms/v1/reports                          delivery reports
 *
 * Authentication: HTTP Basic (username:password) per NextSMS docs.
 */
class NextSmsClient
{
    public function isConfigured(): bool
    {
        $c = $this->config();
        return ! empty($c['username']) && ! empty($c['password']) && ! empty($c['enabled']);
    }

    public function config(): array
    {
        return [
            'username'      => (string) Setting::get('nextsms', 'username', ''),
            'password'      => (string) Setting::get('nextsms', 'password', ''),
            'sender_id'     => (string) Setting::get('nextsms', 'sender_id', 'INTEKI'),
            'api_base'      => (string) Setting::get('nextsms', 'api_base', 'https://messaging-service.co.tz'),
            'enabled'       => (bool)   Setting::get('nextsms', 'enabled', false),
            'callback_url'  => (string) Setting::get('nextsms', 'callback_url', ''),
            'webhook_token' => (string) Setting::get('nextsms', 'webhook_token', ''),
            'webhook_ips'   => (string) Setting::get('nextsms', 'webhook_ips', ''),
        ];
    }

    /**
     * Send a text message to a single recipient.
     *
     * @return array{ok:bool, provider_id:?string, provider_status:?string, raw:array, status_code:int}
     */
    public function sendText(string $recipient, string $body, ?string $senderId = null): array
    {
        $c = $this->requireConfig();
        $r = $this->client()->post($this->url($c, '/api/sms/v1/text/single'), [
            'from'      => $senderId ?: $c['sender_id'],
            'to'        => $this->normalizeMsisdn($recipient),
            'text'      => $body,
            'reference' => $this->makeReference(),
        ]);

        return $this->parseResponse($r);
    }

    /**
     * Send the same body to many recipients in one request.
     *
     * @param string[] $recipients
     * @return array{ok:bool, accepted:int, results:array<array{provider_id:?string,recipient:string,status:?string}>, raw:array, status_code:int}
     */
    public function sendBulk(array $recipients, string $body, ?string $senderId = null): array
    {
        $c = $this->requireConfig();
        $to = array_values(array_filter(array_map(fn ($r) => $this->normalizeMsisdn($r), $recipients)));
        if (empty($to)) {
            throw new RuntimeException('No valid recipients in bulk send.');
        }

        $r = $this->client()->post($this->url($c, '/api/sms/v1/text/multi'), [
            'messages' => array_map(fn ($num) => [
                'from'      => $senderId ?: $c['sender_id'],
                'to'        => [$num],
                'text'      => $body,
                'reference' => $this->makeReference(),
            ], $to),
        ]);

        $raw = $r->json() ?? [];
        $results = [];
        foreach ($raw['messages'] ?? [] as $i => $m) {
            $results[] = [
                'recipient'   => $to[$i] ?? null,
                'provider_id' => $m['messageId'] ?? null,
                'status'      => $m['status']['name'] ?? ($m['status']['groupName'] ?? null),
            ];
        }

        return [
            'ok'          => $r->successful(),
            'accepted'    => count($results),
            'results'     => $results,
            'raw'         => $raw,
            'status_code' => $r->status(),
        ];
    }

    /**
     * Schedule a single text for a future timestamp (NextSMS expects ISO 8601 in TZ tz or UTC).
     */
    public function scheduleText(string $recipient, string $body, \DateTimeInterface $sendAt, ?string $senderId = null): array
    {
        $c = $this->requireConfig();
        $r = $this->client()->post($this->url($c, '/api/sms/v1/text/single/scheduled'), [
            'from'      => $senderId ?: $c['sender_id'],
            'to'        => $this->normalizeMsisdn($recipient),
            'text'      => $body,
            'date'      => $sendAt->format('Y-m-d'),
            'time'      => $sendAt->format('H:i'),
            'reference' => $this->makeReference(),
        ]);
        return $this->parseResponse($r);
    }

    /** Returns NextSMS account credit balance, or null if unavailable. */
    public function balance(): ?float
    {
        $c = $this->requireConfig();
        $r = $this->client()->get($this->url($c, '/api/sms/v1/balance'));
        $j = $r->json() ?? [];
        // NextSMS returns either {sms_balance} or {data: {balance}}; cover both.
        return isset($j['sms_balance'])     ? (float) $j['sms_balance']
             : (isset($j['data']['balance']) ? (float) $j['data']['balance'] : null);
    }

    /** Fetch a delivery report for one provider message id. */
    public function deliveryReport(string $providerId): array
    {
        $c = $this->requireConfig();
        $r = $this->client()->get($this->url($c, '/api/sms/v1/reports'), ['messageId' => $providerId]);
        return $r->json() ?? [];
    }

    private function client(): PendingRequest
    {
        $c = $this->requireConfig();
        return Http::withBasicAuth($c['username'], $c['password'])
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }

    private function url(array $c, string $path): string
    {
        return rtrim($c['api_base'], '/') . $path;
    }

    private function requireConfig(): array
    {
        $c = $this->config();
        if (! $this->isConfigured()) {
            throw new RuntimeException('NextSMS is not configured (username / password / enabled).');
        }
        return $c;
    }

    /**
     * Normalize numbers to NextSMS-friendly format: digits-only, country-coded.
     * 0XXXXXXXXX → 255XXXXXXXXX (TZ default), +255… → 255…, 7XXXXXXXX (9 digits) → 255 + …
     */
    public function normalizeMsisdn(string $r): string
    {
        $d = preg_replace('/\D+/', '', $r) ?? '';
        if ($d === '') return '';
        if (str_starts_with($d, '255')) return $d;
        if (str_starts_with($d, '0'))   return '255' . substr($d, 1);
        if (strlen($d) === 9)           return '255' . $d;
        return $d;
    }

    private function makeReference(): string
    {
        return 'inteki-' . substr(bin2hex(random_bytes(8)), 0, 12);
    }

    /**
     * @return array{ok:bool, provider_id:?string, provider_status:?string, raw:array, status_code:int}
     */
    private function parseResponse(\Illuminate\Http\Client\Response $r): array
    {
        $raw = $r->json() ?? [];
        // NextSMS responses nest under data.messages[].messageId / status.name
        $msg = $raw['data']['messages'][0]
            ?? $raw['messages'][0]
            ?? null;

        $providerId = $msg['messageId']        ?? null;
        $status     = $msg['status']['name']   ?? ($msg['status']['groupName'] ?? null);
        $errMsg     = $raw['error']['message'] ?? ($raw['message'] ?? null);

        return [
            'ok'              => $r->successful() && ($providerId !== null) && (! $errMsg || stripos($errMsg, 'error') === false),
            'provider_id'     => $providerId,
            'provider_status' => $status,
            'raw'             => $raw,
            'status_code'     => $r->status(),
        ];
    }
}
