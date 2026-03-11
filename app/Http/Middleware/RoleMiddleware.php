<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // Check authentication
        if (!auth()->check()) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        $user = $request->user();

        // If your users table has a single 'role' column
        if (!in_array($user->role, $roles)) {
            return response()->json([
                'message' => 'Forbidden .unauthorized user.'
            ], 403);
        }

        return $next($request);
    }
}
