<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'a-brand-new-password';

    private function requestToken(User $user): string
    {
        Notification::fake();
        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk();
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user, &$token) {
            $token = $notification->token;

            return str_contains($notification->toMail($user)->actionUrl, '/reset-password?token='.$token.'&email='.urlencode($user->email));
        });

        return $token;
    }

    public function test_a_user_can_reset_a_forgotten_password_with_the_emailed_link_once(): void
    {
        $user = User::factory()->create(['email' => 'teacher@example.com', 'password' => Hash::make('forgotten-password')]);
        $user->createToken('api');
        $token = $this->requestToken($user);

        $this->postJson('/api/reset-password', ['token' => $token, 'email' => $user->email, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])
            ->assertOk()->assertJsonPath('ok', true);

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => self::NEW_PASSWORD])->assertOk();

        $this->postJson('/api/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'another-new-password', 'password_confirmation' => 'another-new-password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_the_forgot_password_answer_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'real@example.com']);

        $known = $this->postJson('/api/forgot-password', ['email' => 'real@example.com'])->assertOk()->json();
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])->assertOk()->json();

        $this->assertSame($known, $unknown);
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        Notification::assertCount(1);
        $this->postJson('/api/forgot-password', ['email' => 'not-an-email'])->assertUnprocessable();
    }

    public function test_disabled_accounts_get_no_reset_link_and_cannot_use_an_old_one(): void
    {
        $user = User::factory()->create();
        $token = $this->requestToken($user);
        $user->forceFill(['is_active' => false])->save();

        $this->postJson('/api/reset-password', ['token' => $token, 'email' => $user->email, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertFalse(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));

        Notification::fake();
        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk();
        Notification::assertNothingSent();
    }

    public function test_reset_rejects_bad_tokens_weak_passwords_and_mismatched_confirmation(): void
    {
        $user = User::factory()->create(['password' => Hash::make('forgotten-password')]);
        $token = $this->requestToken($user);
        $valid = ['token' => $token, 'email' => $user->email, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD];

        $this->postJson('/api/reset-password', array_merge($valid, ['token' => 'wrong-token']))->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/reset-password', array_merge($valid, ['password' => 'short', 'password_confirmation' => 'short']))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/reset-password', array_merge($valid, ['password_confirmation' => 'does-not-match-pass']))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertTrue(Hash::check('forgotten-password', $user->fresh()->password));
        $this->postJson('/api/reset-password', $valid)->assertOk();
    }
}
