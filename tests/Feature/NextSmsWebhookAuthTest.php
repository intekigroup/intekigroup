<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * NextSMS doesn't sign payloads natively, so we require either a shared
 * bearer token or an IP allow-list. Without auth in production, the webhook
 * must reject the request — otherwise anyone can poison message status.
 */
class NextSmsWebhookAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_without_token_is_rejected_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        Setting::put('nextsms', 'webhook_token', '');
        Setting::put('nextsms', 'webhook_ips', '');

        $this->postJson('/webhooks/nextsms/delivery', [])
            ->assertStatus(401);
    }

    public function test_request_with_wrong_token_is_rejected(): void
    {
        Setting::put('nextsms', 'webhook_token', 'correct-secret');

        $this->withHeaders(['Authorization' => 'Bearer wrong-secret'])
            ->postJson('/webhooks/nextsms/delivery', [])
            ->assertStatus(401);
    }

    public function test_request_with_valid_bearer_token_is_accepted(): void
    {
        Setting::put('nextsms', 'webhook_token', 'correct-secret');

        $this->withHeaders(['Authorization' => 'Bearer correct-secret'])
            ->postJson('/webhooks/nextsms/delivery', [])
            ->assertStatus(200);
    }

    public function test_request_with_x_webhook_token_header_is_accepted(): void
    {
        Setting::put('nextsms', 'webhook_token', 'correct-secret');

        $this->withHeaders(['X-Webhook-Token' => 'correct-secret'])
            ->postJson('/webhooks/nextsms/delivery', [])
            ->assertStatus(200);
    }
}
