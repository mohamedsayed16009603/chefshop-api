<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CookieController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\FeeController;
use App\Http\Controllers\Api\PayrollController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Session\Middleware\StartSession;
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

    // ---------- Member 2 - Store ----------
    // Admin + student can browse, use the cart and place orders.
    Route::middleware('role:admin,student')->group(function () {
        Route::get('/products', [ProductController::class, 'index']);
        Route::get('/products/{product}', [ProductController::class, 'show']);

        // Bonus: the cart is a server-side session, so these routes start the Laravel session.
        Route::middleware(StartSession::class)->group(function () {
            Route::get('/cart', [CartController::class, 'show']);
            Route::post('/cart/items', [CartController::class, 'add']);
            Route::put('/cart/items/{product}', [CartController::class, 'update']);
            Route::delete('/cart/items/{product}', [CartController::class, 'remove']);
            Route::delete('/cart', [CartController::class, 'clear']);

            Route::post('/orders', [OrderController::class, 'store']); // checkout reads the session cart
        });

        Route::get('/orders', [OrderController::class, 'index']);         // student: own orders, admin: all
        Route::get('/orders/{order}', [OrderController::class, 'show']);
    });

    // Admin only: manage products and orders.
    Route::middleware('role:admin')->group(function () {
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);

        Route::put('/orders/{order}', [OrderController::class, 'update']);
        Route::delete('/orders/{order}', [OrderController::class, 'destroy']);
    });

    // ---------- Member 4 - Budget ----------
    // Admin + accountant manage the department budget and read the chart data.
    Route::middleware('role:admin,accountant')->prefix('budget')->group(function () {
        Route::get('/summary', [BudgetController::class, 'summary']);
        Route::get('/entries', [BudgetController::class, 'index']);
        Route::post('/entries', [BudgetController::class, 'store']);
        Route::get('/entries/{entry}', [BudgetController::class, 'show']);
        Route::put('/entries/{entry}', [BudgetController::class, 'update']);
        Route::delete('/entries/{entry}', [BudgetController::class, 'destroy']);
    });

    // ---------- Member 3 - Fees + Payroll ----------
    // Fees: admin + accountant manage invoices. A student may only READ their own
    // (the controller filters by the logged-in user and returns 403 for someone else's invoice).
    Route::middleware('role:admin,accountant,student')->group(function () {
        Route::get('/fees', [FeeController::class, 'index']);
        Route::get('/fees/{invoice}', [FeeController::class, 'show'])->whereNumber('invoice');
    });
    Route::middleware('role:admin,accountant')->group(function () {
        Route::get('/fees/students', [FeeController::class, 'students']);
        Route::post('/fees', [FeeController::class, 'store']);
        Route::put('/fees/{invoice}', [FeeController::class, 'update']);
        Route::post('/fees/{invoice}/pay', [FeeController::class, 'markPaid']);
        Route::delete('/fees/{invoice}', [FeeController::class, 'destroy']);
    });

    // Payroll: admin + accountant only. The salary report is generated on the server as JSON.
    Route::middleware('role:admin,accountant')->prefix('payroll')->group(function () {
        Route::get('/report', [PayrollController::class, 'report']);
        Route::get('/staff', [PayrollController::class, 'index']);
        Route::post('/staff', [PayrollController::class, 'store']);
        Route::get('/staff/{staff}', [PayrollController::class, 'show']);
        Route::put('/staff/{staff}', [PayrollController::class, 'update']);
        Route::delete('/staff/{staff}', [PayrollController::class, 'destroy']);
    });
});
