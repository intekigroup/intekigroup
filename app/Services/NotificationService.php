<?php

namespace App\Services;

use App\Mail\NotificationMail;
use App\Models\AppNotification;
use App\Models\User;
use App\Support\NotificationPreferences;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function push(User|int $user, string $type, string $title, ?string $body = null, ?string $link = null, ?Model $subject = null): ?AppNotification
    {
        $userId = $user instanceof User ? $user->id : $user;

        // Honor user preferences: null = opted out OR inside quiet hours → silently drop.
        $channel = NotificationPreferences::channelFor($userId, $type);
        if ($channel === null) {
            return null;
        }

        // Lightweight dedupe: don't double-emit identical notifications inside one minute.
        $existing = AppNotification::query()
            ->where('user_id', $userId)
            ->where('type', $type)
            ->where('title', $title)
            ->when($subject, fn ($q) => $q->where('subject_type', $subject::class)->where('subject_id', $subject->getKey()))
            ->where('created_at', '>=', now()->subMinute())
            ->first();
        if ($existing) return $existing;

        // In-app row created when channel is in_app or both.
        $notification = null;
        if (in_array($channel, ['in_app', 'both'], true)) {
            $notification = AppNotification::create([
                'user_id'      => $userId,
                'type'         => $type,
                'title'        => $title,
                'body'         => $body,
                'link'         => $link,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id'   => $subject?->getKey(),
            ]);
        }

        // Email when channel is email or both.
        if (in_array($channel, ['email', 'both'], true)) {
            $u = $user instanceof User ? $user : User::find($userId);
            if ($u && $u->email) {
                try {
                    // Use a transient AppNotification if we didn't persist one (email-only).
                    $payload = $notification ?? tap(new AppNotification([
                        'user_id' => $userId, 'type' => $type, 'title' => $title,
                        'body' => $body, 'link' => $link,
                    ]), fn ($n) => $n->setRelation('user', $u));
                    Mail::to($u->email)->send(new NotificationMail($payload));
                } catch (\Throwable $e) {
                    Log::warning('notif.email.failed', ['user' => $userId, 'type' => $type, 'err' => $e->getMessage()]);
                }
            }
        }

        return $notification;
    }

    public function unreadCount(int $userId): int
    {
        return AppNotification::where('user_id', $userId)->whereNull('read_at')->count();
    }
}
