<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\WelcomeVerificationNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_registration_requires_email_verification_and_issues_no_token(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Api Seeker',
            'email' => 'api.seeker@example.com',
            'gender' => 'male',
            'dob' => Carbon::now()->subYears(28)->format('d/m/Y'),
            'marital_status' => 'never_married',
            'password' => 'Password123!',
        ]);

        $response->assertCreated()->assertJsonMissingPath('token');

        $user = User::where('email', 'api.seeker@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertSame(0, $user->tokens()->count());
        Notification::assertSentTo($user, WelcomeVerificationNotification::class);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'api.seeker@example.com',
            'password' => 'Password123!',
        ])->assertForbidden()->assertJsonMissingPath('token');
    }

    public function test_suspended_user_is_signed_out_on_their_next_web_request(): void
    {
        $user = User::factory()->create(['role' => 'seeker', 'is_active' => true]);

        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_suspended_user_api_token_is_rejected_and_revoked(): void
    {
        $user = User::factory()->create(['role' => 'seeker', 'is_active' => true]);
        $token = $user->createToken('mobile');
        $user->update(['is_active' => false]);

        $this->withToken($token->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertForbidden();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
    }

    public function test_banning_a_reported_user_revokes_their_api_tokens(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $reporter = User::factory()->create(['role' => 'seeker', 'is_active' => true]);
        $reported = User::factory()->create(['role' => 'seeker', 'is_active' => true]);
        $token = $reported->createToken('mobile');

        $report = Report::create([
            'reporter_id' => $reporter->id,
            'reported_id' => $reported->id,
            'reason' => 'harassment',
            'status' => 'pending',
        ]);

        $this->actingAs($superAdmin)
            ->post(route('admin.reports.action', $report->id), ['action' => 'ban'])
            ->assertRedirect();

        $this->assertFalse($reported->fresh()->is_active);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
    }

    public function test_verification_link_does_not_log_in_an_already_verified_user(): void
    {
        $user = User::factory()->create(['role' => 'seeker', 'is_active' => true]);

        $this->get($this->verificationUrlFor($user))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_verification_link_does_not_log_in_or_reactivate_a_suspended_user(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'seeker', 'is_active' => false]);

        $this->get($this->verificationUrlFor($user))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->is_active);
    }

    public function test_password_reset_request_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'seeker']);

        $knownResponse = $this->post(route('password.email'), ['email' => $user->email]);
        $unknownResponse = $this->post(route('password.email'), ['email' => 'nobody@example.com']);

        $knownResponse->assertSessionHasNoErrors();
        $unknownResponse->assertSessionHasNoErrors();
        $this->assertSame(
            $knownResponse->getSession()->get('status'),
            $unknownResponse->getSession()->get('status'),
        );
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_resend_verification_does_not_reveal_whether_an_account_exists_or_is_verified(): void
    {
        Notification::fake();
        $verifiedUser = User::factory()->create(['role' => 'seeker']);

        $this->post(route('verification.send'), ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->post(route('verification.send'), ['email' => $verifiedUser->email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        Notification::assertNothingSent();
    }

    public function test_resend_verification_sends_at_most_one_email_per_minute_per_account(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['role' => 'seeker']);

        $this->post(route('verification.send'), ['email' => $user->email]);
        $this->post(route('verification.send'), ['email' => $user->email]);

        Notification::assertSentToTimes($user, WelcomeVerificationNotification::class, 1);
    }

    private function verificationUrlFor(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);
    }
}
