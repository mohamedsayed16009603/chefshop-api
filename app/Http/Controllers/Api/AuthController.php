<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Profile "insert": public signup always creates a student.
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:30', 'alpha_dash', 'unique:users,username'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'picture' => ['nullable', 'string', 'max:500000'],
            'cardNumber' => ['nullable', 'string', 'max:25'],
            'cardHolder' => ['nullable', 'string', 'max:100'],
            'preferences.theme' => ['nullable', 'in:light,dark'],
            'preferences.newsletter' => ['nullable', 'boolean'],
            'preferences.favoriteCategory' => ['nullable', 'in:tools,spices,ready-meals,uniforms,knife-kits'],
        ]);

        $digits = preg_replace('/\D/', '', $data['cardNumber'] ?? '');

        $user = User::create([
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // hashed by the model cast
            'role' => 'student',
            'picture' => $data['picture'] ?? null,
            'card_last4' => $digits !== '' ? substr($digits, -4) : null, // never store the full card number
            'card_holder' => $data['cardHolder'] ?? null,
            'theme' => $data['preferences']['theme'] ?? 'light',
            'newsletter' => $data['preferences']['newsletter'] ?? false,
            'favorite_category' => $data['preferences']['favoriteCategory'] ?? 'spices',
        ]);

        // Confirmation email. A mail problem must never break the signup itself.
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'message' => 'Account created successfully. We sent a confirmation link to your email.',
            'user' => (new UserResource($user))->resolve(),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $user = User::where('username', $data['username'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid username or password.'], 401);
        }

        $token = $user->createToken('chefshop')->plainTextToken;
        $remember = (bool) ($data['remember'] ?? false);
        $fourteenDays = 60 * 24 * 14;

        // Login token: HttpOnly (JavaScript cannot read it) + SameSite=Lax.
        // Remember me = 14 days, otherwise a session cookie.
        $authCookie = cookie('auth_token', $token, $remember ? $fourteenDays : 0, '/', null, false, true, false, 'lax');

        $response = response()->json([
            'message' => 'Logged in successfully.',
            'user' => (new UserResource($user))->resolve(),
        ])->withCookie($authCookie);

        // "Remember my username" cookie: created by the server, readable by Angular (not HttpOnly).
        if ($remember) {
            $response->withCookie(cookie('chefshop_remember', $user->username, $fourteenDays, '/', null, false, false, false, 'lax'));
        } else {
            $response->withCookie(cookie()->forget('chefshop_remember'));
        }

        return $response;
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.'])
            ->withCookie(cookie()->forget('auth_token'));
    }
}