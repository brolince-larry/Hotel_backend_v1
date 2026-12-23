<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdleLogout
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->currentAccessToken()) {

            $token = $user->currentAccessToken();

            if ($token->last_used_at) {

                $idleTime = $token->last_used_at->diffInMinutes(now());

                // If inactive for 10 minutes or more
                if ($idleTime >= 10) {

                    $token->delete();

                    return response()->json([
                        'message' => 'Session expired due to 10 minutes of inactivity. Please login again.'
                    ], 401);
                }
            }

            // Update last activity timestamp
            $token->forceFill([
                'last_used_at' => now(),
            ])->save();
        }

        return $next($request);
    }
}
