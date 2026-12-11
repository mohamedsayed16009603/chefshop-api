<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'username' => 'newstudent',
            'name' => 'New Student',
            'email' => 'new@chefshop.test',
            'password' => 'secret1',
            'cardNumber' => '4242 4242 4242 4242',
            'cardHolder' => 'New Student',
            'preferences' => ['theme' => 'dark', 'newsletter' => true, 'favoriteCategory' => 'tools'],
        ], $overrides);
    }

    /** Logs in through the API and returns the token the server put in the HttpOnly cookie. */
    private function loginAndGetToken(string $username, string $password): string
    {
        $response = $this->postJson('/api/login', ['username' => $username, 'password' => $password]);
        $response->assertOk();

        return $response->getCookie('auth_token', false)->getValue();
    }

    // ---------- register ----------

    public function test_register_creates_a_student_and_keeps_only_the_last_4_card_digits(): void
    {
        $response = $this->postJson('/api/register', $this->registerPayload());

        $response->assertCreated()
            ->assertJsonPath('user.username', 'newstudent')
            ->assertJsonPath('user.role', 'student')
            ->assertJsonPath('user.cardLast4', '4242');

        $user = User::where('username', 'newstudent')->first();
        $this->assertNotNull($user);
        $this->assertSame('4242', $user->card_last4);
        $this->assertTrue(Hash::check('secret1', $user->password)); // stored hashed, not as plain text
        $this->assertNotSame('secret1', $user->password);
    }

    public function test_register_ignores_a_role_sent_by_the_client(): void
    {
        $this->postJson('/api/register', $this->registerPayload(['role' => 'admin']))->assertCreated();

        $this->assertSame('student', User::where('username', 'newstudent')->value('role'));
    }

    public function test_register_rejects_a_duplicate_username_and_email(): void
    {
        User::factory()->create(['username' => 'taken', 'email' => 'taken@chefshop.test']);

        $this->postJson('/api/register', $this->registerPayload(['username' => 'taken', 'email' => 'taken@chefshop.test']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username', 'email']);
    }

    public function test_register_rejects_a_short_password(): void
    {
        $this->postJson('/api/register', $this->registerPayload(['password' => '123']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    // ---------- login / logout ----------

    public function test_login_sets_an_httponly_auth_cookie(): void
    {
        User::factory()->create(['username' => 'sam', 'password' => 'secret1']);

        $response = $this->postJson('/api/login', ['username' => 'sam', 'password' => 'secret1']);

        $response->assertOk()->assertJsonPath('user.username', 'sam');
        $response->assertCookie('auth_token', null, false);
        $this->assertTrue($response->getCookie('auth_token', false)->isHttpOnly());
    }

    public function test_login_with_a_wrong_password_returns_401(): void
    {
        User::factory()->create(['username' => 'sam', 'password' => 'secret1']);

        $this->postJson('/api/login', ['username' => 'sam', 'password' => 'wrong'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid username or password.');
    }

    public function test_remember_me_makes_the_server_set_the_remember_cookie(): void
    {
        User::factory()->create(['username' => 'sam', 'password' => 'secret1']);

        $response = $this->postJson('/api/login', ['username' => 'sam', 'password' => 'secret1', 'remember' => true]);

        $response->assertOk();
        $response->assertCookie('chefshop_remember', 'sam', false);
    }

    public function test_login_without_remember_me_clears_the_remember_cookie(): void
    {
        User::factory()->create(['username' => 'sam', 'password' => 'secret1']);

        $response = $this->postJson('/api/login', ['username' => 'sam', 'password' => 'secret1', 'remember' => false]);

        $response->assertOk();
        $response->assertCookieExpired('chefshop_remember');
    }

    public function test_logout_deletes_the_token(): void
    {
        User::factory()->create(['username' => 'sam', 'password' => 'secret1']);
        $token = $this->loginAndGetToken('sam', 'secret1');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        // JSON test requests only send cookies when withCredentials() is called
        $this->withCredentials()
            ->withUnencryptedCookie('auth_token', $token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    // ---------- profile (retrieve / update / delete) ----------

    public function test_profile_requires_login(): void
    {
        $this->getJson('/api/profile')
            ->assertStatus(401)
            ->assertJsonPath('message', 'You must be logged in.');
    }

    public function test_profile_can_be_read_with_the_login_cookie(): void
    {
        User::factory()->create(['username' => 'sam', 'password' => 'secret1', 'name' => 'Sam Student']);
        $token = $this->loginAndGetToken('sam', 'secret1');

        $this->withCredentials()
            ->withUnencryptedCookie('auth_token', $token)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('user.username', 'sam')
            ->assertJsonPath('user.name', 'Sam Student');
    }

    public function test_profile_can_be_updated(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);
        Sanctum::actingAs($user);

        $this->putJson('/api/profile', [
            'name' => 'New Name',
            'preferences' => ['theme' => 'dark', 'newsletter' => true],
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Profile updated.')
            ->assertJsonPath('user.name', 'New Name')
            ->assertJsonPath('user.preferences.theme', 'dark');

        $this->assertSame('New Name', $user->fresh()->name);
    }

    public function test_profile_update_rejects_an_email_used_by_someone_else(): void
    {
        User::factory()->create(['email' => 'other@chefshop.test']);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/profile', ['email' => 'other@chefshop.test'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_profile_can_be_deleted(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('message', 'Account deleted.');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    // ---------- roles ----------

    public function test_a_student_is_blocked_from_an_admin_route_with_403(): void
    {
        Sanctum::actingAs(User::factory()->create()); // role: student

        $this->getJson('/api/admin/ping')->assertStatus(403);
    }

    public function test_an_admin_can_open_the_admin_route(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/admin/ping')->assertOk()->assertJsonPath('message', 'admin ok');
    }

    public function test_the_admin_route_needs_login(): void
    {
        $this->getJson('/api/admin/ping')->assertStatus(401);
    }

    // ---------- cookies created by the server ----------

    public function test_the_server_creates_the_consent_cookie_on_the_first_visit(): void
    {
        $response = $this->getJson('/api/cookies/init');

        $response->assertOk()->assertJsonPath('consent', 'no');
        $response->assertCookie('chefshop_consent', 'no', false);
    }

    public function test_the_server_does_not_overwrite_an_existing_consent_cookie(): void
    {
        $response = $this->withCredentials()
            ->withUnencryptedCookie('chefshop_consent', 'yes')
            ->getJson('/api/cookies/init');

        $response->assertOk()->assertJsonPath('consent', 'yes');
        $response->assertCookieMissing('chefshop_consent');
    }

    public function test_accepting_the_notice_sets_the_consent_cookie_to_yes(): void
    {
        $response = $this->postJson('/api/cookies/consent');

        $response->assertOk();
        $response->assertCookie('chefshop_consent', 'yes', false);
    }
}