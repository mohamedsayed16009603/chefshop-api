<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    // retrieve
    public function show(Request $request): JsonResponse
    {
        return response()->json(['user' => (new UserResource($request->user()))->resolve()]);
    }

    // update
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:6', 'max:100'],
            'picture' => ['sometimes', 'nullable', 'string', 'max:500000'],
            'preferences.theme' => ['sometimes', 'in:light,dark'],
            'preferences.newsletter' => ['sometimes', 'boolean'],
            'preferences.favoriteCategory' => ['sometimes', 'in:tools,spices,ready-meals,uniforms,knife-kits'],
        ]);

        $changes = array_intersect_key($data, array_flip(['name', 'email', 'picture']));

        if (! empty($data['password'])) {
            $changes['password'] = $data['password'];
        }
        if (isset($data['preferences']['theme'])) {
            $changes['theme'] = $data['preferences']['theme'];
        }
        if (isset($data['preferences']['newsletter'])) {
            $changes['newsletter'] = $data['preferences']['newsletter'];
        }
        if (isset($data['preferences']['favoriteCategory'])) {
            $changes['favorite_category'] = $data['preferences']['favoriteCategory'];
        }

        $user->update($changes);

        return response()->json([
            'message' => 'Profile updated.',
            'user' => (new UserResource($user->fresh()))->resolve(),
        ]);
    }

    // delete
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Account deleted.'])
            ->withCookie(cookie()->forget('auth_token'))
            ->withCookie(cookie()->forget('chefshop_remember'));
    }
}