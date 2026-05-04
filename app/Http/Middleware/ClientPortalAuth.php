<?php

namespace App\Http\Middleware;

use App\Models\Client;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ClientPortalAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $clientId = $request->session()->get('portal_client_id');
        if (! $clientId) {
            return redirect('/portal');
        }
        $client = Client::find($clientId);
        if (! $client) {
            $request->session()->forget(['portal_client_id', 'portal_token_id']);
            return redirect('/portal');
        }
        $request->attributes->set('portal_client', $client);
        return $next($request);
    }
}
