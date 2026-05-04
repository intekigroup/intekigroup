<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsAppCloudClient
{
    /** Returns true when settings are populated enough to attempt a real send. */
    public function isConfigured(): bool
    {
        $cfg = $this->config();
        return ! empty($cfg['token']) && ! empty($cfg['phone_number_id']) && ! empty($cfg['enabled']);
    }

    public function config(): array
    {
        return [
            'token'           => (string) Setting::get('whatsapp', 'token', ''),
            'phone_number_id' => (string) Setting::get('whatsapp', 'phone_number_id', ''),
            'api_version'     => (string) Setting::get('whatsapp', 'api_version', 'v20.0'),
            'api_base'        => (string) Setting::get('whatsapp', 'api_base', 'https://graph.facebook.com'),
            'default_template'=> (string) Setting::get('whatsapp', 'default_template', ''),
            'verify_token'    => (string) Setting::get('whatsapp', 'verify_token', ''),
            'app_secret'      => (string) Setting::get('whatsapp', 'app_secret', ''),
            'enabled'         => (bool)   Setting::get('whatsapp', 'enabled', false),
        ];
    }

    /**
     * Send a free-form text message. Note: Meta only allows free-form text within
     * a 24-hour customer-service window — outside that you must use a template.
     *
     * @return array{ok:bool, provider_id:?string, raw:array, status_code:int}
     */
    public function sendText(string $recipient, string $body): array
    {
        $cfg = $this->config();
        if (! $this->isConfigured()) {
            throw new RuntimeException('WhatsApp Cloud API is not configured (token / phone_number_id / enabled).');
        }

        $to = $this->normalizeRecipient($recipient);
        $endpoint = rtrim($cfg['api_base'], '/') . '/' . $cfg['api_version'] . '/' . $cfg['phone_number_id'] . '/messages';

        $resp = Http::withToken($cfg['token'])
            ->acceptJson()
            ->timeout(15)
            ->post($endpoint, [
                'messaging_product' => 'whatsapp',
                'to'                => $to,
                'type'              => 'text',
                'text'              => ['preview_url' => false, 'body' => $body],
            ]);

        $raw = $resp->json() ?? [];
        $providerId = $raw['messages'][0]['id'] ?? null;

        return [
            'ok'          => $resp->successful() && $providerId !== null,
            'provider_id' => $providerId,
            'raw'         => $raw,
            'status_code' => $resp->status(),
        ];
    }

    /**
     * Send an approved Meta template (the only legal way to message OUTSIDE the 24h window).
     * @param array<int,string> $bodyVars  positional {{1}}, {{2}}…
     */
    public function sendTemplate(string $recipient, string $templateName, string $lang = 'en', array $bodyVars = []): array
    {
        $components = [];
        if (! empty($bodyVars)) {
            $components[] = [
                'type'       => 'body',
                'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $bodyVars),
            ];
        }
        return $this->post([
            'type'     => 'template',
            'template' => [
                'name'       => $templateName,
                'language'   => ['code' => $lang],
                'components' => $components,
            ],
        ], $recipient);
    }

    /**
     * Interactive reply buttons (max 3, ids must be ≤256 chars, titles ≤20 chars).
     * @param array<int,array{id:string,title:string}> $buttons
     */
    public function sendButtons(string $recipient, string $bodyText, array $buttons, ?string $headerText = null, ?string $footerText = null): array
    {
        $payload = [
            'type'        => 'interactive',
            'interactive' => [
                'type' => 'button',
                'body' => ['text' => $bodyText],
                'action' => [
                    'buttons' => array_slice(array_map(fn ($b) => [
                        'type'  => 'reply',
                        'reply' => ['id' => $b['id'], 'title' => substr($b['title'], 0, 20)],
                    ], $buttons), 0, 3),
                ],
            ],
        ];
        if ($headerText) $payload['interactive']['header'] = ['type' => 'text', 'text' => $headerText];
        if ($footerText) $payload['interactive']['footer'] = ['text' => $footerText];

        return $this->post($payload, $recipient);
    }

    /**
     * Interactive list (sectioned picker, max 10 rows total).
     * @param array<int,array{title:string,rows:array<int,array{id:string,title:string,description?:string}>}> $sections
     */
    public function sendList(string $recipient, string $bodyText, string $buttonLabel, array $sections, ?string $headerText = null, ?string $footerText = null): array
    {
        $payload = [
            'type'        => 'interactive',
            'interactive' => [
                'type'   => 'list',
                'body'   => ['text' => $bodyText],
                'action' => [
                    'button'   => substr($buttonLabel, 0, 20),
                    'sections' => $sections,
                ],
            ],
        ];
        if ($headerText) $payload['interactive']['header'] = ['type' => 'text', 'text' => $headerText];
        if ($footerText) $payload['interactive']['footer'] = ['text' => $footerText];

        return $this->post($payload, $recipient);
    }

    /** Send a media message by URL. type ∈ image|document|audio|video. */
    public function sendMedia(string $recipient, string $type, string $link, ?string $caption = null, ?string $filename = null): array
    {
        $media = ['link' => $link];
        if ($caption  && in_array($type, ['image','document','video'], true)) $media['caption'] = $caption;
        if ($filename && $type === 'document') $media['filename'] = $filename;

        return $this->post([
            'type' => $type,
            $type  => $media,
        ], $recipient);
    }

    /** Resolve a media id to a temp downloadable URL + binary, used for inbound images/documents. */
    public function downloadMedia(string $mediaId): array
    {
        $cfg = $this->config();
        if (! $this->isConfigured()) throw new RuntimeException('WhatsApp Cloud API is not configured.');

        $endpoint = rtrim($cfg['api_base'], '/') . '/' . $cfg['api_version'] . '/' . $mediaId;
        $meta = Http::withToken($cfg['token'])->acceptJson()->timeout(15)->get($endpoint);
        $url  = $meta->json('url');
        $mime = $meta->json('mime_type');
        if (! $url) return ['ok' => false, 'raw' => $meta->json() ?? [], 'status_code' => $meta->status()];

        $bin = Http::withToken($cfg['token'])->timeout(60)->get($url);
        return [
            'ok'          => $bin->successful(),
            'mime'        => $mime,
            'bytes'       => $bin->successful() ? $bin->body() : null,
            'status_code' => $bin->status(),
        ];
    }

    /** Shared HTTP poster — every send goes through here for consistent return shape + endpoint composition. */
    private function post(array $partial, string $recipient): array
    {
        $cfg = $this->config();
        if (! $this->isConfigured()) {
            throw new RuntimeException('WhatsApp Cloud API is not configured (token / phone_number_id / enabled).');
        }
        $endpoint = rtrim($cfg['api_base'], '/') . '/' . $cfg['api_version'] . '/' . $cfg['phone_number_id'] . '/messages';
        $body = array_merge([
            'messaging_product' => 'whatsapp',
            'to'                => $this->normalizeRecipient($recipient),
        ], $partial);

        $resp = Http::withToken($cfg['token'])->acceptJson()->timeout(15)->post($endpoint, $body);
        $raw  = $resp->json() ?? [];

        return [
            'ok'          => $resp->successful() && isset($raw['messages'][0]['id']),
            'provider_id' => $raw['messages'][0]['id'] ?? null,
            'raw'         => $raw,
            'status_code' => $resp->status(),
        ];
    }

    /** Normalize +255 745 389 941 → 255745389941 (Cloud API expects digits-only with country code). */
    private function normalizeRecipient(string $r): string
    {
        $digits = preg_replace('/\D+/', '', $r);
        if (str_starts_with($digits, '0')) {
            // Local 0XXXXXXXXX → strip leading 0, prefix 255 (TZ default).
            $digits = '255' . substr($digits, 1);
        }
        return $digits;
    }
}
