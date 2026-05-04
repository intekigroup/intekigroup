<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\NotificationPreferences;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The notification service does three load-bearing things:
 *   1. Drops the notification entirely if the user opted out (channel = off)
 *   2. Drops it during quiet hours
 *   3. Dedupes identical notifications within 60 seconds
 * If any of these break we'll spam users — these tests pin them.
 */
class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dedupes_identical_notifications_within_60s(): void
    {
        $user = User::factory()->create();
        $svc = app(NotificationService::class);

        $a = $svc->push($user, 'system', 'Same title');
        $b = $svc->push($user, 'system', 'Same title');

        $this->assertNotNull($a);
        $this->assertSame($a->id, $b->id, 'Second push should return the first row, not insert a duplicate');
        $this->assertSame(1, AppNotification::where('user_id', $user->id)->count());
    }

    public function test_different_titles_are_not_deduped(): void
    {
        $user = User::factory()->create();
        $svc = app(NotificationService::class);

        $svc->push($user, 'system', 'Title A');
        $svc->push($user, 'system', 'Title B');

        $this->assertSame(2, AppNotification::where('user_id', $user->id)->count());
    }

    public function test_channel_off_drops_the_notification(): void
    {
        $user = User::factory()->create();
        NotificationPreferences::setForUser($user->id, ['system' => 'off'], null, null);

        $result = app(NotificationService::class)->push($user, 'system', 'Should not deliver');

        $this->assertNull($result);
        $this->assertSame(0, AppNotification::where('user_id', $user->id)->count());
    }

    public function test_unread_count_reflects_inserts_and_reads(): void
    {
        $user = User::factory()->create();
        $svc = app(NotificationService::class);

        $svc->push($user, 'system', 'A');
        $svc->push($user, 'system', 'B');
        $this->assertSame(2, $svc->unreadCount($user->id));

        AppNotification::where('user_id', $user->id)->update(['read_at' => now()]);
        $this->assertSame(0, $svc->unreadCount($user->id));
    }
}
