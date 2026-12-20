<?php

namespace App\Http\Middleware;

use App\Models\SyncApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SyncTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();

        if (! $plainToken) {
            return response()->json(['message' => 'Missing bearer token.'], 401);
        }

        $tokenHash = hash('sha256', $plainToken);
        $token = SyncApiToken::with('user')
            ->where('token_hash', $tokenHash)
            ->first();

        if (! $token || ! $token->user) {
            return response()->json(['message' => 'Invalid sync token.'], 401);
        }

        if ($token->expires_at && $token->expires_at->isPast()) {
            return response()->json(['message' => 'Sync token has expired.'], 401);
        }

        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinutes(5))) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        Auth::setUser($token->user);
        $request->setUserResolver(static fn () => $token->user);
        $request->attributes->set('sync_token', $token);

        return $next($request);
    }
}
