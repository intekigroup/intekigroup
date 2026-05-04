<?php

namespace Tests\Feature;

use App\Support\NotificationPreferences;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Quiet-hours window is one of the trickier bits because it must wrap midnight.
 * We have a real complaint risk if 22:00 → 06:00 doesn't cover 02:00.
 */
class NotificationPreferencesQuietHoursTest extends TestCase
{
    use RefreshDatabase;

    public function test_blank_window_means_never_quiet(): void
    {
        $userId = 1;
        NotificationPreferences::setForUser($userId, [], '', '');

        $this->assertSame('in_app', NotificationPreferences::channelFor($userId, 'system', Carbon::parse('2026-05-04 03:00')));
    }

    public function test_simple_daytime_window(): void
    {
        $userId = 1;
        NotificationPreferences::setForUser($userId, [], '12:00', '14:00');

        $this->assertNull(NotificationPreferences::channelFor($userId, 'system', Carbon::parse('2026-05-04 13:00')));
        $this->assertSame('in_app', NotificationPreferences::channelFor($userId, 'system', Carbon::parse('2026-05-04 11:00')));
        $this->assertSame('in_app', NotificationPreferences::channelFor($userId, 'system', Carbon::parse('2026-05-04 14:00')));
    }

    public function test_window_wraps_midnight(): void
    {
        $userId = 1;
        NotificationPreferences::setForUser($userId, [], '22:00', '06:00');

        // Inside the window
        $this->assertNull(NotificationPreferences::channelFor($userId, 'system', Carbon::parse('2026-05-04 23:30')));
        $this->assertNull(NotificationPreferences::channelFor($userId, 'system', Carbon::parse('2026-05-04 02:00')));
        $this->assertNull(NotificationPreferences::channelFor($userId, 'system', Carbon::parse('2026-05-04 05:59')));

        // Outside the window
        $this->assertSame('in_app', NotificationPreferences::channelFor($userId, 'system', Carbon::parse('2026-05-04 06:00')));
        $this->assertSame('in_app', NotificationPreferences::channelFor($userId, 'system', Carbon::parse('2026-05-04 12:00')));
    }

    public function test_unknown_type_defaults_to_in_app(): void
    {
        $userId = 1;
        $this->assertSame('in_app', NotificationPreferences::channelFor($userId, 'never.heard.of', Carbon::parse('2026-05-04 12:00')));
    }
}
