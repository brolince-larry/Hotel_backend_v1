<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoggerService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|string|email|unique:users',
            'password' => 'required|string|confirmed|min:8',
        ]);
        $user= User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password)
        ]);
        $token = $user->createToken('auth_token')->plainTextToken;
        return response()->json([
            'message' => 'User registered successfully',
            'token' => $token,
            'user' => $user
        ],201);
    }
    public function login(Request $request, LoggerService $logger)
    {
        $key = 'login-attempts:' . $request->ip() . '|' . strtolower((string) $request->input('email'));

        if (RateLimiter::tooManyAttempts($key, 4)) {
            $logger->log('login_locked', "Too many login attempts for {$request->email}");
            return response()->json([
                'message' => 'Too many login attempts. Please try again in ' . RateLimiter::availableIn($key) . ' seconds.',
            ], 429);
        }

        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string|min:8',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {
            RateLimiter::hit($key, 60); // Lock for 60 seconds after limit reached
            $logger->log('login_failed', "Invalid login attempt for {$request->email}");

            return response()->json([
                'message' => 'Invalid login credentials.',
            ], 401);
        }

        RateLimiter::clear($key);
        $user = Auth::user();

        // Revoke old tokens (Single Device Login)
        $user->tokens()->delete();

        // Create new token
        $token = $user->createToken('auth_token')->plainTextToken;

        $logger->log('login_success', "Login successful for {$request->email}");

        return response()->json([
            'message' => 'Logged in successfully',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role, // Ensure this exists in your Migration
                'avatar' => $user->avatar, // This prevents the 'undefined avatar' crash
                'phone' => $user->phone,
            ],
        ]);
    }    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'message' => 'Logged out',
        ]);
    }
}
