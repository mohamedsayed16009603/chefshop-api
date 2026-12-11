<?php

namespace Tests\Feature\Store;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Shared helpers for the Member 2 store tests.
abstract class StoreTestCase extends TestCase
{
    use RefreshDatabase;

    private int $userCounter = 0;

    protected function makeUser(string $role): User
    {
        $this->userCounter++;
        $username = "{$role}{$this->userCounter}";

        return User::create([
            'username' => $username,
            'name' => ucfirst($role).' Test',
            'email' => "{$username}@chefshop.test",
            'password' => 'secret123',
            'role' => $role,
        ]);
    }

    protected function loginAs(string $role): User
    {
        $user = $this->makeUser($role);
        Sanctum::actingAs($user);

        return $user;
    }

    /**
     * The cart lives in the server session. A real browser sends the session cookie back
     * automatically; in tests we copy it from the last response into the next request.
     */
    protected function keepSession(TestResponse $response): TestResponse
    {
        $cookie = $response->getCookie(config('session.cookie'), false);
        if ($cookie) {
            $this->withCredentials()->withUnencryptedCookie($cookie->getName(), $cookie->getValue());
        }

        return $response;
    }
}
