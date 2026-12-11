<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CookieController extends Controller
{
    private const ONE_YEAR = 60 * 24 * 365;

    // Called once when the app starts. On the first visit the SERVER creates the cookie.
    public function init(Request $request): JsonResponse
    {
        $current = $request->cookie('chefshop_consent');
        $response = response()->json(['consent' => $current ?? 'no']);

        if ($current === null) {
            $response->withCookie(cookie('chefshop_consent', 'no', self::ONE_YEAR, '/', null, false, false, false, 'lax'));
        }

        return $response;
    }

    // The user clicked "Got it".
    public function consent(): JsonResponse
    {
        return response()->json(['message' => 'Cookie preference saved.'])
            ->withCookie(cookie('chefshop_consent', 'yes', self::ONE_YEAR, '/', null, false, false, false, 'lax'));
    }
}