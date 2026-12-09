<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Admin-only authentication (Sanctum bearer tokens). There is no registration endpoint.
 * "Remember me" issues a 30-day token; otherwise the token expires after 12 hours.
 */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|max:190',
            'password' => 'required|string|max:200',
            'remember' => 'boolean',
        ]);

        $user = User::where('email', $data['email'])->first();

        // Same response for unknown email, wrong password and non-admin: no account enumeration.
        if (!$user || !$user->isAdmin() || !Hash::check($data['password'], $user->password)) {
            return $this->fail('Invalid credentials.', 401);
        }

        $remember = (bool) ($data['remember'] ?? false);
        $expires = $remember ? now()->addDays(30) : now()->addHours(12);

        $user->tokens()->where('name', 'admin')->where('expires_at', '<', now())->delete();
        $token = $user->createToken('admin', ['admin'], $expires)->plainTextToken;
        $user->forceFill(['last_login_at' => now()])->save();

        return $this->ok([
            'token' => $token,
            'expires_at' => $expires->toIso8601String(),
            'user' => $this->present($user),
        ], 'Welcome back.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok($this->present($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        return $this->ok(null, 'Logged out.');
    }

    /** Always returns the same message, whether or not the email belongs to an admin. */
    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => 'required|email|max:190']);

        $user = User::where('email', $data['email'])->where('is_admin', true)->first();
        if ($user) {
            Password::broker()->sendResetLink(['email' => $user->email]);
        }

        return $this->ok(null, 'If that email belongs to an administrator, a reset link has been sent.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(10)->mixedCase()->numbers()],
        ]);

        $user = User::where('email', $data['email'])->where('is_admin', true)->first();
        if (!$user) {
            return $this->fail('This password reset link is invalid or has expired.', 422);
        }

        $status = Password::broker()->reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete(); // sign out every session
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? $this->ok(null, 'Password updated. You can now sign in.')
            : $this->fail('This password reset link is invalid or has expired.', 422);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', PasswordRule::min(10)->mixedCase()->numbers()],
        ]);
        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->password)) {
            return $this->fail('Current password is incorrect.', 422, ['current_password' => ['Current password is incorrect.']]);
        }
        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        // Keep the current session, revoke the others.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();
        return $this->ok(null, 'Password changed.');
    }

    private function present(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->username, 'email' => $user->email, 'last_login_at' => $user->last_login_at];
    }
}
