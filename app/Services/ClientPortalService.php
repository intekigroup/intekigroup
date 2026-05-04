<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientPortalToken;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ClientPortalService
{
    /** Default TTL for new magic links. */
    public const TTL_DAYS = 30;

    public function issueToken(Client $client, ?int $userId = null, ?string $sentVia = null, int $ttlDays = self::TTL_DAYS): ClientPortalToken
    {
        return ClientPortalToken::create([
            'client_id'     => $client->id,
            'created_by_id' => $userId,
            'token'         => Str::random(64),
            'expires_at'    => Carbon::now()->addDays($ttlDays),
            'sent_via'      => $sentVia,
        ]);
    }

    public function urlFor(ClientPortalToken $tk): string
    {
        return url('/portal/enter/' . $tk->token);
    }

    public function findValid(string $token): ?ClientPortalToken
    {
        $tk = ClientPortalToken::where('token', $token)->first();
        return ($tk && $tk->isValid()) ? $tk : null;
    }
}
