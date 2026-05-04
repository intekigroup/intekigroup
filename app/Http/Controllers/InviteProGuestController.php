<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteProGuestRequest;
use App\Models\InviteProEvent;
use App\Models\InviteProGuest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InviteProGuestController extends Controller
{
    public function create(InviteProEvent $event): View
    {
        return view('invitepro.guests.form', [
            'event' => $event,
            'guest' => new InviteProGuest([
                'card_type'      => 'single',
                'allowed_guests' => 1,
                'is_vip'         => false,
                'side'           => 'general',
                'status'         => 'not_sent',
            ]),
        ]);
    }

    public function store(InviteProGuestRequest $request, InviteProEvent $event): RedirectResponse
    {
        $data = $request->validated();
        $data['event_id']    = $event->id;
        $data['card_number'] = $this->nextCardNumber($event);
        $data['qr_token']    = $this->generateQrToken();

        InviteProGuest::create($data);

        return redirect()
            ->route('invitepro.events.show', $event)
            ->with('success', "Guest {$data['name']} added.");
    }

    public function edit(InviteProGuest $guest): View
    {
        $guest->load('event');
        return view('invitepro.guests.form', [
            'event' => $guest->event,
            'guest' => $guest,
        ]);
    }

    public function update(InviteProGuestRequest $request, InviteProGuest $guest): RedirectResponse
    {
        $guest->update($request->validated());

        return redirect()
            ->route('invitepro.events.show', $guest->event_id)
            ->with('success', "Guest {$guest->name} updated.");
    }

    public function scan(Request $request, InviteProGuest $guest): RedirectResponse
    {
        $alreadyScanned = in_array($guest->status, ['scanned','duplicate_scan']);
        $guest->update([
            'status'     => $alreadyScanned ? 'duplicate_scan' : 'scanned',
            'scanned_at' => now(),
        ]);

        return back()->with('success', $alreadyScanned
            ? "Duplicate scan recorded for {$guest->name}."
            : "{$guest->name} scanned in.");
    }

    public function destroy(InviteProGuest $guest): RedirectResponse
    {
        $eventId = $guest->event_id;
        $name    = $guest->name;
        $guest->delete();

        return redirect()
            ->route('invitepro.events.show', $eventId)
            ->with('success', "Guest {$name} removed.");
    }

    private function nextCardNumber(InviteProEvent $event): string
    {
        $count = InviteProGuest::where('event_id', $event->id)->count() + 1;
        return $event->number . '-G' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    private function generateQrToken(): string
    {
        do {
            $token = Str::random(32);
        } while (InviteProGuest::where('qr_token', $token)->exists());
        return $token;
    }
}
