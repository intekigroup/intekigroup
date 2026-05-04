<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Meta requires us to verify the X-Hub-Signature-256 HMAC on every inbound
 * webhook event. If we got this wrong, anyone could forge inbound messages
 * and trigger lead-creation / bot replies.
 */
class WhatsAppWebhookSignatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_without_signature_is_rejected_when_secret_set(): void
    {
        Setting::put('whatsapp', 'app_secret', 'shhh');

        $this->postJson('/webhooks/whatsapp', ['entry' => []])
            ->assertStatus(403);
    }

    public function test_request_with_invalid_signature_is_rejected(): void
    {
        Setting::put('whatsapp', 'app_secret', 'shhh');

        $this->withHeaders(['X-Hub-Signature-256' => 'sha256=' . str_repeat('0', 64)])
            ->postJson('/webhooks/whatsapp', ['entry' => []])
            ->assertStatus(403);
    }

    public function test_request_with_valid_signature_is_accepted(): void
    {
        $secret = 'shhh';
        Setting::put('whatsapp', 'app_secret', $secret);

        $body = json_encode(['entry' => []]);
        $sig = 'sha256=' . hash_hmac('sha256', $body, $secret);

        $this->call(
            'POST',
            '/webhooks/whatsapp',
            [], [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $sig],
            $body,
        )->assertStatus(200);
    }

    public function test_verify_endpoint_rejects_wrong_token(): void
    {
        Setting::put('whatsapp', 'verify_token', 'expected-token');

        $this->get('/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=abc')
            ->assertStatus(403);
    }

    public function test_verify_endpoint_returns_challenge_for_correct_token(): void
    {
        Setting::put('whatsapp', 'verify_token', 'expected-token');

        $this->get('/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=expected-token&hub_challenge=abc-123')
            ->assertStatus(200)
            ->assertSee('abc-123');
    }
}
