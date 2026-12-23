<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AppLogger;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AuthController extends Controller implements HasMiddleware
{
    private const USER_CACHE_TTL = 300; // 5 minutes
    private const RATE_LIMIT_TTL = 60;  // 1 minute
    private const MAX_LOGIN_ATTEMPTS = 10;

    public static function middleware(): array
    {
        $isLocal = in_array(app()->environment(), ['local', 'testing'], true);

        if ($isLocal) {
            return [
                new Middleware('auth:sanctum', except: ['login', 'register']),
                new Middleware('throttle:30,1', only: ['login', 'register']),
            ];
        }

        return [
            new Middleware('auth:sanctum', except: ['login', 'register']),
            new Middleware('throttle:' . self::MAX_LOGIN_ATTEMPTS . ',' . self::RATE_LIMIT_TTL, only: ['login']),
            new Middleware('throttle:10,1', only: ['register']),
        ];
    }

    private function isLocalEnvironment(): bool
    {
        return in_array(app()->environment(), ['local', 'testing']);
    }

    private function logPerformance(string $methodName, float $startTime, float $endTime): void
    {
        $executionTimeMs = ($endTime - $startTime) * 1000;
        $thresholdMs = $this->isLocalEnvironment() ? 2000 : 1000;

        if ($executionTimeMs > $thresholdMs) {
            AppLogger::warning("Performance Warning: {$methodName} took {$executionTimeMs} ms");
        } else {
            AppLogger::debug("Performance: {$methodName} executed in {$executionTimeMs} ms");
        }
    }

    public function register(Request $request): JsonResponse
    {
        $startTime = microtime(true);
        AppLogger::info('Registration started', ['ip' => $request->ip()]);

        $passwordRules = $this->isLocalEnvironment()
            ? ['required', 'string', 'min:6']
            : [
                'required',
                'string',
                'min:8',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/[0-9]/',
                'regex:/[^A-Za-z0-9]/',
            ];

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255|unique:users',
            'password' => $passwordRules,
            'password_confirmation' => 'required|same:password',
        ]);

        if ($validator->fails()) {
            AppLogger::warning('Registration validation failed', [
                'errors' => $validator->errors()->all(),
                'ip' => $request->ip(),
                'email' => $request->input('email'),
            ]);

            return response()->json([
                'isSuccess' => false,
                'error_message' => $validator->errors(),
            ], 422);
        }

        $email = filter_var($request->input('email'), FILTER_SANITIZE_EMAIL);
        $password = $request->input('password');

        try {
            DB::beginTransaction();

            $user = User::create([
                'email' => $email,
                'password' => Hash::make($password),
                'activation_code' => Str::random(60),
                'activation_expiry' => now()->addMinutes(60),
            ]);

            if (!$this->isLocalEnvironment()) {
                // Mail::to($user->email)->queue(new VerifyEmail($user));
            } else {
                $user->update([
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
                AppLogger::info('Local environment: auto-activated user', ['user_id' => $user->id]);
            }

            DB::afterCommit(function () use ($user) {
                event(new Registered($user));
            });

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            AppLogger::error('User registration failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'email' => $email,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'isSuccess' => false,
                'error_message' => $this->isLocalEnvironment()
                    ? 'Registration failed: ' . $e->getMessage()
                    : 'Registration failed',
            ], 500);
        }

        AppLogger::info('User registered successfully', [
            'email' => $user->email,
            'user_id' => $user->id,
            'environment' => app()->environment(),
        ]);

        $this->logPerformance('register', $startTime, microtime(true));

        return response()->json([
            'message' => $this->isLocalEnvironment()
                ? 'User registered successfully. Account auto-activated for local testing.'
                : 'User registered successfully. Please verify your email.',
            'user_id' => $user->id,
            'auto_activated' => $this->isLocalEnvironment(),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $startTime = microtime(true);
        $isLocal = $this->isLocalEnvironment();
        $ip = $request->ip();

        $this->validateLogin($request);
        $tValidation = microtime(true);

        $email = $request->input('email');
        $password = $request->input('password');
        $rateLimiterKey = 'login_attempts:' . md5($ip . '|' . $email);

        if (!$isLocal && $this->hasTooManyLoginAttempts($rateLimiterKey)) {
            $retryAfter = Cache::get($rateLimiterKey . ':timer', self::RATE_LIMIT_TTL);
            AppLogger::warning('Rate limit exceeded', ['email' => $email, 'ip' => $ip, 'retry_after' => $retryAfter]);

            return response()->json([
                'isSuccess' => false,
                'message' => "Too many login attempts. Please wait {$retryAfter} seconds.",
                'retryAfter' => $retryAfter,
                'availableRetries' => 0,
            ], 429);
        }

        $user = User::where('email', $email)
            ->select('id', 'email', 'password', 'is_active', 'email_verified_at')
            ->first();
        $tDbQuery = microtime(true);

        if (!$user || !Hash::check($password, $user->password)) {
            if (!$isLocal) {
                $this->incrementLoginAttempts($rateLimiterKey);
            }
            AppLogger::warning('Login failed: invalid credentials', ['email' => $email, 'ip' => $ip]);

            return response()->json([
                'isSuccess' => false,
                'message' => 'Unauthorized - Invalid credentials',
                'availableRetries' => $isLocal ? 'unlimited' : $this->retriesLeft($rateLimiterKey),
            ], 401);
        }
        $tHashCheck = microtime(true);

        if (isset($user->is_active) && !$user->is_active) {
            AppLogger::warning('Inactive account login attempt', ['email' => $email, 'user_id' => $user->id]);

            return response()->json([
                'isSuccess' => false,
                'message' => 'Account is not active',
            ], 403);
        }

        if (!$isLocal && !$user->email_verified_at) {
            AppLogger::warning('Unverified email login attempt', ['email' => $email, 'user_id' => $user->id]);

            return response()->json([
                'isSuccess' => false,
                'message' => 'Please verify your email before logging in',
            ], 403);
        }

        if (!$isLocal) {
            $this->clearLoginAttempts($rateLimiterKey);
        }

        Auth::guard('web')->login($user, (bool) $request->boolean('remember'));
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }
        $tSessionStart = microtime(true);

        if ($isLocal) {
            AppLogger::debug('Login timing breakdown (ms)', [
                'validation'    => round(($tValidation - $startTime) * 1000, 2),
                'db_query'      => round(($tDbQuery - $tValidation) * 1000, 2),
                'hash_check'    => round(($tHashCheck - $tDbQuery) * 1000, 2),
                'session_start' => round(($tSessionStart - $tHashCheck) * 1000, 2),
            ]);
        }

        AppLogger::info('Login successful', ['email' => $user->email, 'user_id' => $user->id]);
        $this->logPerformance('login', $startTime, microtime(true));

        return response()->json([
            'isSuccess' => true,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
            ],
            'environment' => app()->environment(),
        ]);
    }

    private function validateLogin(Request $request): void
    {
        $rules = [
            'email' => 'required|email|max:255',
            'password' => $this->isLocalEnvironment() ? 'required|string|min:6' : 'required|string|min:8',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            AppLogger::warning('Login validation errors', [
                'errors' => $validator->errors()->all(),
                'email' => $request->input('email'),
                'ip' => $request->ip(),
                'environment' => app()->environment(),
            ]);
            throw new HttpException(400, json_encode([
                'isSuccess' => false,
                'error_message' => $validator->errors(),
            ]));
        }
    }

    public function me(Request $request): JsonResponse
    {
        $startTime = microtime(true);
        $user = $request->user();

        if (!$user) {
            AppLogger::warning('Unauthorized access to /me');
            throw new HttpException(401, 'Unauthorized');
        }

        $userData = Cache::remember('auth_user:' . $user->id, self::USER_CACHE_TTL, function () use ($user) {
            return [
                'id' => $user->id,
                'email' => $user->email,
            ];
        });

        AppLogger::info('User profile retrieved', ['user_id' => $user->id]);
        $this->logPerformance('me', $startTime, microtime(true));

        return response()->json($userData);
    }

    public function logout(Request $request): JsonResponse
    {
        $startTime = microtime(true);
        $userId = Auth::id();

        if ($userId) {
            Cache::forget('auth_user:' . $userId);
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        AppLogger::info('User logged out', ['user_id' => $userId]);
        $this->logPerformance('logout', $startTime, microtime(true));

        return response()->json([
            'isSuccess' => true,
            'message' => 'Successfully logged out',
        ]);
    }

    private function hasTooManyLoginAttempts(string $key): bool
    {
        return !$this->isLocalEnvironment() && Cache::get($key, 0) >= self::MAX_LOGIN_ATTEMPTS;
    }

    private function incrementLoginAttempts(string $key): void
    {
        if ($this->isLocalEnvironment()) {
            return;
        }
        Cache::add($key, 0, self::RATE_LIMIT_TTL);
        Cache::increment($key);
        if (!Cache::has($key . ':timer')) {
            Cache::put($key . ':timer', self::RATE_LIMIT_TTL, self::RATE_LIMIT_TTL);
        }
    }

    private function retriesLeft(string $key): int
    {
        if ($this->isLocalEnvironment()) {
            return PHP_INT_MAX;
        }
        return max(0, self::MAX_LOGIN_ATTEMPTS - Cache::get($key, 0));
    }

    private function clearLoginAttempts(string $key): void
    {
        if ($this->isLocalEnvironment()) {
            return;
        }
        Cache::forget($key);
        Cache::forget($key . ':timer');
    }
}
