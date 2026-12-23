<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AppLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Throwable;

final class GoogleAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        try {
            /** @var AbstractProvider $driver */
            $driver = Socialite::driver('google');
            $googleUser = $driver->userFromToken($validated['token']);
        } catch (Throwable $e) {
            AppLogger::warning('Google token verification failed', [
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'isSuccess' => false,
                'message' => 'Invalid Google token',
            ], 401);
        }

        $email = $googleUser->getEmail();
        if (!$email) {
            return response()->json([
                'isSuccess' => false,
                'message' => 'Google account did not provide an email address',
            ], 401);
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            $user = User::create([
                'email' => $email,
                'google_id' => $googleUser->getId(),
                'password' => Hash::make(Str::random(32)),
                'is_active' => true,
                'activated_at' => now(),
                'email_verified_at' => now(),
            ]);
        } else {
            if (isset($user->is_active) && !$user->is_active) {
                return response()->json([
                    'isSuccess' => false,
                    'message' => 'Account is not active',
                ], 403);
            }

            if (!$user->google_id) {
                $user->google_id = $googleUser->getId();
                $user->email_verified_at ??= now();
                $user->save();
            }
        }

        Auth::guard('web')->login($user, true);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        AppLogger::info('Google login successful', [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return response()->json([
            'isSuccess' => true,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
            ],
            'environment' => app()->environment(),
        ]);
    }
}
