<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Support\NotificationPreferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationsController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'all'); // all|unread

        $items = AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->latest('id')
            ->paginate(40);

        $kpis = [
            'unread' => AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->count(),
            'total'  => AppNotification::where('user_id', $request->user()->id)->count(),
        ];

        return view('notifications.index', [
            'items'   => $items,
            'kpis'    => $kpis,
            'filter'  => $filter,
        ]);
    }

    public function read(Request $request, AppNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== $request->user()->id) abort(403);
        $notification->forceFill(['read_at' => now()])->save();

        return $notification->link ? redirect($notification->link) : back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('success', 'All notifications marked read.');
    }

    public function preferences(Request $request): View
    {
        return view('notifications.preferences', [
            'types'    => NotificationPreferences::TYPES,
            'channels' => NotificationPreferences::CHANNELS,
            'prefs'    => NotificationPreferences::getForUser($request->user()->id),
        ]);
    }

    public function savePreferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'channels'   => ['array'],
            'channels.*' => ['string', 'in:in_app,email,both,off'],
            'quiet_from' => ['nullable', 'date_format:H:i'],
            'quiet_to'   => ['nullable', 'date_format:H:i'],
        ]);

        NotificationPreferences::setForUser(
            $request->user()->id,
            $data['channels'] ?? [],
            $data['quiet_from'] ?? null,
            $data['quiet_to'] ?? null,
        );

        return redirect()->route('notifications.preferences')->with('success', 'Preferences saved.');
    }
}
