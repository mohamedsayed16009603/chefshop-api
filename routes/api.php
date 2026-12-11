<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CookieController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));

// Cookies created by the server
Route::get('/cookies/init', [CookieController::class, 'init']);
Route::post('/cookies/consent', [CookieController::class, 'consent']);

// Link from the confirmation email (the "signed" middleware checks the signature and expiry)
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('signed')
    ->name('verification.verify');

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Laravel redirects logged-out users to the route named "login".
// In an API there is no login page, so this answers with a JSON 401 instead.
Route::get('/login', fn () => response()->json(['message' => 'You must be logged in.'], 401))
    ->name('login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/email/resend', [EmailVerificationController::class, 'resend'])->middleware('throttle:3,1');

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::delete('/profile', [ProfileController::class, 'destroy']);

    // Test route to prove role restrictions work. Members 2-4 add their routes like this.
    Route::get('/admin/ping', fn () => response()->json(['message' => 'admin ok']))
        ->middleware('role:admin');
});