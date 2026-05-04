<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Brand;
use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\Setting;
use App\Services\BotEngine;
use App\Services\LeadCaptureService;
use App\Services\WhatsAppCloudClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WhatsAppWebhookController extends Controller
{
    /** GET handshake from Meta. */
    public function verify(Request $request): Response
    {
        $verifyToken = (string) Setting::get('whatsapp', 'verify_token', '');
        $mode        = $request->query('hub_mode');
        $token       = $request->query('hub_verify_token');
        $challenge   = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $verifyToken !== '' && hash_equals($verifyToken, (string) $token)) {
            return response((string) $challenge, 200);
        }
        return response('Forbidden', 403);
    }

    /** POST event payload from Meta. */
    public function receive(Request $request, BotEngine $bot, LeadCaptureService $leads): JsonResponse
    {
        // Verify Meta's HMAC signature so attackers can't forge inbound messages.
        // Skipped only when no app_secret is configured (initial setup grace).
        $appSecret = (string) Setting::get('whatsapp', 'app_secret', '');
        if ($appSecret !== '') {
            $sig = (string) $request->header('X-Hub-Signature-256', '');
            $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);
            if (! hash_equals($expected, $sig)) {
                Log::warning('whatsapp.webhook.bad_signature', ['ip' => $request->ip()]);
                return response()->json(['error' => 'invalid signature'], 403);
            }
        }

        $payload = $request->all();
        $entries = $payload['entry'] ?? [];
        $stored  = 0;
        $statusUpdates = 0;
        $newInbound = [];

        foreach ($entries as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];
                foreach ($value['messages'] ?? [] as $msg) {
                    $row = $this->ingestInbound($msg, $value);
                    if ($row) {
                        $newInbound[] = $row->id;
                        $stored++;
                    }
                }
                foreach ($value['statuses'] ?? [] as $st) {
                    if ($this->ingestStatus($st)) $statusUpdates++;
                }
            }
        }

        // Hand off to bot + lead capture AFTER returning 200 so Meta doesn't retry on slow downstream calls.
        if (! empty($newInbound)) {
            \Illuminate\Support\Facades\App::terminating(function () use ($newInbound, $bot, $leads) {
                foreach ($newInbound as $id) {
                    if (! ($row = CommunicationMessage::withoutGlobalScopes()->find($id))) continue;
                    try { $leads->captureFromInbound($row); }
                    catch (\Throwable $e) { Log::warning('lead.capture.failed', ['id' => $id, 'err' => $e->getMessage()]); }
                    try { $bot->handle($row->fresh()); }
                    catch (\Throwable $e) { Log::warning('bot.handle.failed',  ['id' => $id, 'err' => $e->getMessage()]); }
                }
            });
        }

        Log::info('whatsapp.webhook', ['inbound' => $stored, 'status_updates' => $statusUpdates]);
        return response()->json(['ok' => true, 'inbound' => $stored, 'status_updates' => $statusUpdates]);
    }

    private function ingestInbound(array $msg, array $value): ?CommunicationMessage
    {
        $from         = (string) ($msg['from'] ?? '');
        $providerId   = (string) ($msg['id']   ?? '');
        $type         = (string) ($msg['type'] ?? 'text');
        $contactName  = (string) ($value['contacts'][0]['profile']['name'] ?? '');

        if ($providerId === '' || $from === '') return null;

        if (CommunicationMessage::withoutGlobalScopes()->where('provider_message_id', $providerId)->exists()) {
            return null;
        }

        $client    = $this->findClientByMsisdn($from);
        $brandId   = $this->resolveBrandId($value);
        $parsed    = $this->parseInbound($msg, $type);
        $convId    = $this->conversationIdFor($from, $brandId);
        $contextId = $msg['context']['id'] ?? null;

        // Stash the WA contact profile name inside json_payload so downstream lead capture can use it.
        $msgWithMeta = $msg + ($contactName ? ['_contact_name' => $contactName] : []);

        $row = CommunicationMessage::create([
            'brand_id'            => $brandId,
            'client_id'           => $client?->id,
            'related_type'        => $client ? Client::class : null,
            'related_id'          => $client?->id,
            'conversation_id'     => $convId,
            'channel'             => 'whatsapp',
            'direction'           => 'in',
            'recipient'           => $from,
            'subject'             => $contactName ? "Inbound from {$contactName}" : 'Inbound WhatsApp',
            'body'                => $parsed['body'],
            'message_type'        => 'support',
            'status'              => 'delivered',
            'sent_at'             => isset($msg['timestamp']) ? \Carbon\Carbon::createFromTimestamp((int) $msg['timestamp']) : now(),
            'provider_message_id' => $providerId,
            'provider_status'     => 'received',
            'in_reply_to_id'      => $contextId,
            'json_payload'        => $msgWithMeta,
            'media_type'          => $parsed['media_type'],
            'media_url'           => $parsed['media_url'],
        ]);

        // Mark our outbound message as 'replied' if user is replying to one of ours.
        if ($contextId) {
            CommunicationMessage::withoutGlobalScopes()
                ->where('provider_message_id', $contextId)
                ->where('direction', 'out')
                ->limit(1)
                ->update(['status' => 'replied']);
        }

        // Download media (image/document/audio/video) and attach to the message.
        if (! empty($parsed['media_id'])) {
            $this->downloadAndAttach($row, $parsed['media_id'], $parsed['media_type'], $parsed['filename'] ?? null);
        }

        return $row;
    }

    /**
     * @return array{body:string, media_type:?string, media_url:?string, media_id:?string, filename:?string}
     */
    private function parseInbound(array $msg, string $type): array
    {
        $r = ['body' => '[' . $type . ']', 'media_type' => null, 'media_url' => null, 'media_id' => null, 'filename' => null];

        switch ($type) {
            case 'text':
                $r['body'] = (string) ($msg['text']['body'] ?? '');
                break;

            case 'image':
            case 'document':
            case 'audio':
            case 'video':
            case 'sticker':
                $r['media_type'] = $type;
                $r['media_id']   = $msg[$type]['id'] ?? null;
                $r['filename']   = $msg[$type]['filename'] ?? null;
                $caption         = $msg[$type]['caption'] ?? null;
                $r['body']       = $caption ?: ('[' . $type . ($r['filename'] ? ': ' . $r['filename'] : '') . ']');
                break;

            case 'location':
                $lat = $msg['location']['latitude']  ?? null;
                $lon = $msg['location']['longitude'] ?? null;
                $name = $msg['location']['name']     ?? '';
                $r['body'] = "[location] {$name} {$lat},{$lon}";
                break;

            case 'button': // template button reply
                $r['body'] = (string) ($msg['button']['text'] ?? '[button]');
                break;

            case 'interactive':
                $sub = $msg['interactive']['type'] ?? null;
                if ($sub === 'button_reply') {
                    $r['body'] = (string) ($msg['interactive']['button_reply']['title'] ?? '[button_reply]');
                } elseif ($sub === 'list_reply') {
                    $r['body'] = (string) ($msg['interactive']['list_reply']['title'] ?? '[list_reply]');
                }
                break;

            case 'contacts':
                $name = $msg['contacts'][0]['name']['formatted_name'] ?? '';
                $r['body'] = "[contact] {$name}";
                break;
        }
        return $r;
    }

    /**
     * Conversation grouping: same phone+brand within a 24h rolling window.
     * Uses last message's conversation_id if recent, otherwise mints a new one.
     */
    private function conversationIdFor(string $from, ?int $brandId): string
    {
        $recent = CommunicationMessage::withoutGlobalScopes()
            ->where('channel', 'whatsapp')
            ->where('recipient', $from)
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->where('created_at', '>=', now()->subHours(24))
            ->latest('id')
            ->value('conversation_id');

        return $recent ?: 'wa_' . Str::ulid();
    }

    private function downloadAndAttach(CommunicationMessage $row, string $mediaId, string $type, ?string $filename): void
    {
        try {
            $wa = app(WhatsAppCloudClient::class);
            if (! $wa->isConfigured()) return;
            $r = $wa->downloadMedia($mediaId);
            if (! ($r['ok'] ?? false) || empty($r['bytes'])) return;

            $ext  = $this->guessExt($type, $r['mime'] ?? null, $filename);
            $name = ($filename ?: ('whatsapp_' . Str::ulid())) . ($filename ? '' : '.' . $ext);
            $path = 'attachments/whatsapp/' . date('Y/m') . '/' . Str::ulid() . '_' . $name;
            Storage::disk('public')->put($path, $r['bytes']);

            Attachment::create([
                'attachable_type' => CommunicationMessage::class,
                'attachable_id'   => $row->id,
                'uploaded_by_id'  => null,
                'original_name'   => $name,
                'mime_type'       => $r['mime'] ?? 'application/octet-stream',
                'size'            => strlen($r['bytes']),
                'disk'            => 'public',
                'path'            => $path,
                'purpose'         => 'whatsapp_inbound',
            ]);

            $row->forceFill(['media_url' => Storage::disk('public')->url($path)])->save();
        } catch (\Throwable $e) {
            Log::warning('whatsapp.media.download.failed', ['msg_id' => $row->id, 'err' => $e->getMessage()]);
        }
    }

    private function guessExt(string $type, ?string $mime, ?string $filename): string
    {
        if ($filename && str_contains($filename, '.')) return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return match ($mime) {
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
            'audio/ogg'  => 'ogg', 'audio/mpeg' => 'mp3',
            'video/mp4'  => 'mp4',
            'application/pdf' => 'pdf',
            default => match ($type) {
                'image' => 'jpg', 'audio' => 'ogg', 'video' => 'mp4', 'document' => 'bin', default => 'bin',
            },
        };
    }

    private function ingestStatus(array $st): bool
    {
        $providerId = (string) ($st['id'] ?? '');
        $newStatus  = (string) ($st['status'] ?? '');
        if ($providerId === '' || $newStatus === '') return false;

        $msg = CommunicationMessage::withoutGlobalScopes()->where('provider_message_id', $providerId)->first();
        if (! $msg) return false;

        $mapped = match ($newStatus) {
            'sent'      => 'sent',
            'delivered' => 'delivered',
            'read'      => 'read',
            'failed'    => 'failed',
            default     => null,
        };

        $patch = ['provider_status' => $newStatus];
        if ($mapped) $patch['status'] = $mapped;
        if ($newStatus === 'failed') $patch['error_reason'] = $st['errors'][0]['title'] ?? 'failed';
        $msg->forceFill($patch)->save();
        return true;
    }

    private function findClientByMsisdn(string $from): ?Client
    {
        $tail = Client::normalizePhone($from);
        if (! $tail) return null;

        return Client::withoutGlobalScopes()
            ->where('phone_normalized', $tail)
            ->first();
    }

    private function resolveBrandId(array $value): ?int
    {
        $phoneNumberId = $value['metadata']['phone_number_id'] ?? null;
        if ($phoneNumberId) {
            $b = Setting::get('whatsapp', 'phone_number_id', '');
            if ($b !== '' && $b == $phoneNumberId) {
                $defaultBrandId = (int) Setting::get('whatsapp', 'brand_id', 0);
                if ($defaultBrandId) return $defaultBrandId;
            }
        }
        return (int) Brand::where('is_active', true)->orderBy('sort_order')->value('id');
    }
}
