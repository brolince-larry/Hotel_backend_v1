<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    /**
     * Get logged-in user profile
     */
    public function profile(Request $request)
    {
        return response()->json([
            'status' => true,
            'user' => $request->user()
        ]);
    }

    /**
     * Update profile information & avatar
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        // Capture data except avatar first
        $userData = $request->only('name', 'email', 'phone');

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            // Delete old avatar if it exists in storage
            if ($user->avatar) {
                Storage::delete('public/avatars/' . $user->avatar);
            }

            $file = $request->file('avatar');
            $filename = \Illuminate\Support\Str::random(40) . '.' . $file->guessExtension();

            // Store file
            $file->storeAs('public/avatars', $filename);

            // Add new filename to the update array
            $userData['avatar'] = $filename;
        }

        $user->update($userData);

        return response()->json([
            'status' => true,
            'message' => 'Profile updated successfully',
            'user' => $user->fresh() // fresh() returns updated model data
        ]);
    }

    /**
     * Change user password with security check
     */
    public function changePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:8|confirmed' // Min 8 is standard for modern apps
        ]);

        // Check if old password matches
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Current password is incorrect'
            ], 400);
        }

        // Save new password and revoke other sessions
        $user->update([
            'password' => Hash::make($request->new_password)
        ]);
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json([
            'status' => true,
            'message' => 'Password updated successfully'
        ]);
    }
}
