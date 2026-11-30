<?php

namespace App\Http\Controllers\Api;

use App\Events\UserRegister;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Exceptions\JWTException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        return response()->json([
            'message' => 'Registration successful. Please verify your email.',
            'user' => $user,
        ], 201);
    }

    public function verifyEmail(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);

        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return response()->json(['message' => 'Invalid verification link.'], 403);
        }

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/welcome?verified=1');
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.'], 400);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent.']);
    }

    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember_me' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $credentials = $request->only('email', 'password');
        $ttl = $request->boolean('remember_me') ? 43200 : 1440;

        if (!$token = auth('api')->setTTL($ttl)->attempt($credentials)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        return $this->respondWithToken($token, auth('api')->user(), $ttl);
    }

    public function me(): JsonResponse
    {
        return response()->json([
            'user' => auth('api')->user(),
        ]);
    }

    public function refresh(): JsonResponse
    {
        try {
            $newToken = auth('api')->refresh();
            $ttl = config('jwt.ttl');
            return $this->respondWithToken($newToken, auth('api')->user(), $ttl);
        } catch (JWTException $e) {
            return response()->json(['message' => 'Token cannot be refreshed'], 401);
        }
    }

    public function logout(): JsonResponse
    {
        try {
            auth('api')->logout();
        } catch (JWTException $e) {
            // اگر توکن از قبل منقضی شده بود، فقط کوکی را پاک کن
        }

        $cookie = cookie()->forget('access_token');

        return response()->json(['message' => 'Successfully logged out'])
            ->withCookie($cookie);
    }

    protected function respondWithToken(string $token, $user, int $ttlMinutes, int $status = 200): JsonResponse
    {
        $isProduction = app()->isProduction();

        $cookie = cookie(
            name: 'access_token',
            value: $token,
            minutes: $ttlMinutes,
            path: '/',
            domain: config('session.domain'),
            secure: $isProduction, // در پروداکشن فقط HTTPS
            httpOnly: true,
            raw: false,
            sameSite: $isProduction ? 'none' : 'lax' // اگر فرانت و بک روی دو دامنه جدا هستند در پروداکشن 'none' لازم است
        );

        $payload = [
            'user' => $user,
            'expires_in' => $ttlMinutes * 60,
        ];

        // فقط در محیط توسعه توکن در JSON فرستاده می‌شود
        if (!$isProduction) {
            $payload['access_token'] = $token;
            $payload['token_type'] = 'bearer';
        }

        return response()->json($payload, $status)->withCookie($cookie);
    }
}
