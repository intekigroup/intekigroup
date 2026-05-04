<?php

namespace App\Http\Controllers;

use App\Models\CommunicationMessage;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NextSmsWebhookController extends Controller
{
    /**
     * Delivery-report callback from NextSMS.
     * Expected payload shape varies; we accept either a single record or {data:[...]}
     * and look for fields: messageId, status (name + groupName), price.
     */
    public function delivery(Request $request): JsonResponse
    {
        if (! $this->authenticate($request)) {
            Log::warning('nextsms.webhook.unauthenticated', [
                'ip' => $request->ip(),
                'ua' => substr((string) $request->userAgent(), 0, 120),
            ]);
            return response()->json(['error' => 'unauthenticated'], 401);
        }

        $payload = $request->all();
        $items   = $payload['data'] ?? (isset($payload['messageId']) ? [$payload] : []);

        $updated = 0;
        foreach ($items as $row) {
            $providerId = $row['messageId'] ?? null;
            if (! $providerId) continue;

            $statusName  = $row['status']['name']      ?? null;
            $statusGroup = $row['status']['groupName'] ?? null;
            $price       = isset($row['price']['pricePerMessage']) ? (float) $row['price']['pricePerMessage'] : null;

            $msg = CommunicationMessage::query()
                ->withoutGlobalScopes()
                ->where('provider_message_id', $providerId)
                ->first();
            if (! $msg) continue;

            $newStatus = $this->mapStatus($statusGroup);
            $msg->forceFill(array_filter([
                'status'          => $newStatus,
                'provider_status' => $statusName ?: $msg->provider_status,
                'cost'            => $price,
            ], fn ($v) => $v !== null && $v !== ''))->save();
            $updated++;
        }

        Log::info('nextsms.webhook.delivery', ['updated' => $updated, 'count' => count($items)]);
        return response()->json(['ok' => true, 'updated' => $updated]);
    }

    /**
     * Authenticate inbound delivery callbacks. NextSMS does not sign payloads natively,
     * so we require either a shared bearer token (configured in settings/sms.webhook_token
     * and registered with NextSMS as the callback auth header), or a same-IP allow-list
     * (settings/sms.webhook_ips, comma-separated).
     *
     * If neither is configured AND APP_ENV=production, the request is rejected loudly.
     * Outside production we accept (with a warning logged) so dev/staging dashboards
     * with no secret yet still flow through.
     */
    private function authenticate(Request $request): bool
    {
        $expectedToken = trim((string) Setting::get('nextsms', 'webhook_token', ''));
        $allowedIps    = array_filter(array_map('trim', explode(',', (string) Setting::get('nextsms', 'webhook_ips', ''))));

        if ($expectedToken !== '') {
            $header = (string) $request->header('Authorization', '');
            $given  = preg_match('/^Bearer\s+(.+)$/i', $header, $m) ? trim($m[1]) : (string) $request->header('X-Webhook-Token', '');
            if ($given !== '' && hash_equals($expectedToken, $given)) {
                return true;
            }
            return false;
        }

        if (! empty($allowedIps)) {
            return in_array($request->ip(), $allowedIps, true);
        }

        if (app()->environment('production')) {
            return false;
        }

        Log::warning('nextsms.webhook.unauthenticated.allowed_in_non_prod', ['ip' => $request->ip()]);
        return true;
    }

    /** Map NextSMS status groupName to our internal status. */
    private function mapStatus(?string $group): ?string
    {
        return match (strtoupper((string) $group)) {
            'DELIVERED'                  => 'delivered',
            'PENDING'                    => 'sent',
            'EXPIRED', 'UNDELIVERABLE',
            'REJECTED', 'FAILED'         => 'failed',
            default                      => null,
        };
    }
}
