<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;

class NotificationPreferences
{
    /** Catalogue of notification types users can tune. */
    public const TYPES = [
        'task.assigned'   => 'Task assigned to me',
        'task.due'        => 'Task due soon / overdue',
        'task.completed'  => 'Task I created was completed',
        'payment.proof'   => 'Client uploaded payment proof',
        'comm.inbound'    => 'Inbound WhatsApp / SMS reply',
        'expense.pending' => 'Expense pending my approval',
        'stock.low'       => 'Stock running low',
        'system'          => 'System messages',
    ];

    public const CHANNELS = [
        'in_app' => 'In-app only',
        'email'  => 'Email only',
        'both'   => 'In-app + email',
        'off'    => 'Off',
    ];

    public static function getForUser(int $userId): array
    {
        return [
            'channels'   => (array)  Setting::get('notif', 'user:' . $userId . ':channels', []),
            'quiet_from' => (string) Setting::get('notif', 'user:' . $userId . ':quiet_from', ''),
            'quiet_to'   => (string) Setting::get('notif', 'user:' . $userId . ':quiet_to', ''),
        ];
    }

    public static function setForUser(int $userId, array $channels, ?string $quietFrom, ?string $quietTo): void
    {
        // Drop unknown types and 'off'-equivalent empties.
        $clean = [];
        foreach ($channels as $type => $ch) {
            if (! array_key_exists($type, self::TYPES)) continue;
            if (! in_array($ch, array_keys(self::CHANNELS), true)) continue;
            $clean[$type] = $ch;
        }
        Setting::put('notif', 'user:' . $userId . ':channels',   $clean);
        Setting::put('notif', 'user:' . $userId . ':quiet_from', $quietFrom ?: '');
        Setting::put('notif', 'user:' . $userId . ':quiet_to',   $quietTo   ?: '');
    }

    /**
     * @return string|null  'in_app' | 'email' | 'both' | null  (null = drop entirely)
     */
    public static function channelFor(int $userId, string $type, ?Carbon $now = null): ?string
    {
        $prefs = self::getForUser($userId);
        $ch = $prefs['channels'][$type] ?? 'in_app'; // default
        if ($ch === 'off') return null;
        if (self::isQuietNow($prefs['quiet_from'], $prefs['quiet_to'], $now)) return null;
        return $ch;
    }

    private static function isQuietNow(string $from, string $to, ?Carbon $now = null): bool
    {
        if ($from === '' || $to === '') return false;
        $now    = ($now ?? Carbon::now())->format('H:i');
        // Window can wrap midnight (e.g. 22:00 → 06:00).
        if ($from <= $to) {
            return $now >= $from && $now < $to;
        }
        return $now >= $from || $now < $to;
    }
}
