<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    /**
     * GET /api/auth/profile
     * Return the authenticated user's profile.
     */
    public function profile(Request $request)
    {
        $user = Auth::user();
        // Ensure a profile row exists even if the user never saved one yet
        $profile = $user->profile ?? $user->profile()->create([]);

        return response()->json([
            'profile' => $profile,
            'avatar_url' => $profile->avatar
                ? asset('storage/' . $profile->avatar)
                : null,
        ], 200);
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'username'    => 'required|string|max:255',
            'email'   => 'required|email|max:255',
            'contact' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'avatar'  => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);
        if ($request->hasFile('avatar')) {
            // delete old avatar file if one exists, to avoid orphaned files
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $file = $request->file('avatar');
            $extension = $file->getClientOriginalExtension();
            $filename = 'profile' . str_pad($user->id, 2, '0', STR_PAD_LEFT) . '.' . $extension;
            // saves physical file to: storage/app/public/profiles/profile01.jpg
            $path = $file->storeAs('users/' . $user->id . '/avatar', $filename, 'public');
            // store the relative path (not the full url) on the user model
            $validated['avatar'] = $path;
        }

        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user->fresh(),
            'avatar_url' => $user->fresh()->avatar ? asset('storage/' . $user->fresh()->avatar) : null,
        ], 200);
    }


}