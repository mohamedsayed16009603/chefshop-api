<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function verificationUrl(User $user, ?string $hash = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => $hash ?? sha1($user->email),
        ]);
    }

    public function test_registering_sends_a_confirmation_email_and_the_user_starts_unconfirmed(): void
    {
        Notification::fake();

        $this->postJson('/api/register', [
            'username' => 'mailtest',
            'name' => 'Mail Test',
            'email' => 'mailtest@chefshop.test',
            'password' => 'secret1',
        ])->assertCreated()->assertJsonPath('user.emailVerified', false);

        $user = User::where('username', 'mailtest')->first();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_the_confirmation_link_marks_the_email_as_confirmed(): void
    {
        $user = User::factory()->unverified()->create();

        $this->get($this->verificationUrl($user))->assertRedirectContains('verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_tampered_link_is_rejected_with_403(): void
    {
        $user = User::factory()->unverified()->create();

        $this->getJson($this->verificationUrl($user).'x')->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_link_with_the_wrong_hash_is_rejected_with_403(): void
    {
        $user = User::factory()->unverified()->create();

        $this->getJson($this->verificationUrl($user, 'not-the-right-hash'))->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_resending_needs_login(): void
    {
        $this->postJson('/api/email/resend')->assertStatus(401);
    }

    public function test_an_unconfirmed_user_can_ask_for_a_new_confirmation_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/email/resend')
            ->assertOk()
            ->assertJsonPath('message', 'Confirmation email sent. Check your inbox.');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_a_confirmed_user_does_not_get_another_email(): void
    {
        Notification::fake();
        Sanctum::actingAs(User::factory()->create()); // factory users are confirmed

        $this->postJson('/api/email/resend')
            ->assertOk()
            ->assertJsonPath('message', 'Your email is already confirmed.');

        Notification::assertNothingSent();
    }
}