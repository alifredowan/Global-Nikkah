<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WaliLink;
use App\Notifications\WaliConnectionApprovedNotification;
use App\Notifications\WaliConnectionRequestNotification;
use App\Notifications\WelcomeVerificationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class WaliEmailApprovalAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_registration_dispatches_welcome_verification_email(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Fatima Zahra',
            'email' => 'fatima@example.com',
            'phone' => '4155552671',
            'phone_country' => 'US',
            'gender' => 'female',
            'dob' => '15/05/1998',
            'marital_status' => 'never_married',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'terms' => '1',
            'role' => 'seeker',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertGuest();

        $user = User::where('email', 'fatima@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);
        $this->assertFalse((bool) $user->is_verified);

        Notification::assertSentTo($user, WelcomeVerificationNotification::class);
    }

    public function test_unverified_user_cannot_login_and_is_redirected_to_verification_notice(): void
    {
        $user = User::factory()->create([
            'email' => 'unverified.seeker@example.com',
            'password' => bcrypt('SecurePassword123!'),
            'role' => 'seeker',
            'email_verified_at' => null,
            'is_verified' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'unverified.seeker@example.com',
            'password' => 'SecurePassword123!',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertGuest();
        $response->assertSessionHasErrors('email');
        $response->assertSessionHas('unverified_email', 'unverified.seeker@example.com');
    }

    public function test_unverified_user_cannot_access_protected_routes(): void
    {
        $user = User::factory()->create([
            'role' => 'seeker',
            'email_verified_at' => null,
            'is_verified' => false,
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'));
        $response->assertRedirect(route('verification.notice'));

        $discoverResponse = $this->actingAs($user)->get(route('discovery.index'));
        $discoverResponse->assertRedirect(route('verification.notice'));
    }

    public function test_user_can_verify_email_via_signed_url(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
            'is_verified' => false,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addHours(24),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $response = $this->get($verificationUrl);

        $response->assertRedirect(route('profile.edit'));
        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->is_verified, 'Confirming an email must not grant the identity badge.');
    }

    public function test_login_and_register_pages_render_password_view_toggles(): void
    {
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $loginResponse->assertSee('showPassword');
        $loginResponse->assertSee('aria-label="Toggle password visibility"', false);

        $registerResponse = $this->get(route('register'));
        $registerResponse->assertOk();
        $registerResponse->assertSee('showPass');
        $registerResponse->assertSee('showConfirm');
    }

    public function test_seeker_linking_wali_dispatches_wali_connection_request_email(): void
    {
        Notification::fake();

        $seeker = User::factory()->create(['gender' => 'female']);
        $waliUser = User::factory()->create(['gender' => 'male', 'email' => 'brother.wali@example.com']);

        $response = $this->actingAs($seeker)->post('/wali/link', [
            'wali_name' => 'Brother Tariq',
            'relationship_type' => 'brother',
            'permission_level' => 'approve_required',
            'wali_email' => 'brother.wali@example.com',
            'wali_phone' => '+15550001111',
        ]);

        $response->assertSessionHas('success');

        $link = WaliLink::where('seeker_user_id', $seeker->id)->first();
        $this->assertNotNull($link);
        $this->assertEquals('pending', $link->status);
        $this->assertNotNull($link->invite_token);

        Notification::assertSentTo($waliUser, WaliConnectionRequestNotification::class);
    }

    public function test_seeker_cannot_link_wali_if_account_does_not_exist_in_system(): void
    {
        $seeker = User::factory()->create(['gender' => 'female']);

        $response = $this->actingAs($seeker)->post('/wali/link', [
            'wali_name' => 'Non Existent Person',
            'relationship_type' => 'father',
            'permission_level' => 'approve_required',
            'wali_email' => 'doesnt.exist.guardian@example.com',
            'wali_phone' => '+15559998888',
        ]);

        $response->assertSessionHasErrors('wali_email');
        $this->assertEquals(0, WaliLink::where('seeker_user_id', $seeker->id)->count());
    }

    public function test_seeker_cannot_link_themselves_as_own_wali(): void
    {
        $seeker = User::factory()->create(['gender' => 'female', 'email' => 'seeker.sister@example.com']);

        $response = $this->actingAs($seeker)->post('/wali/link', [
            'wali_name' => 'Self',
            'relationship_type' => 'father',
            'permission_level' => 'approve_required',
            'wali_email' => 'seeker.sister@example.com',
        ]);

        $response->assertSessionHasErrors('wali_email');
        $this->assertEquals(0, WaliLink::where('seeker_user_id', $seeker->id)->count());
    }

    public function test_wali_can_view_invitation_page_via_token(): void
    {
        $seeker = User::factory()->create(['gender' => 'female', 'name' => 'Amina Seeker']);
        $link = WaliLink::create([
            'seeker_user_id' => $seeker->id,
            'wali_name' => 'Father Farooq',
            'wali_email' => 'farooq@example.com',
            'relationship_type' => 'father',
            'permission_level' => 'approve_required',
            'status' => 'pending',
            'invite_token' => 'secure-invite-token-456',
        ]);

        $wali = User::factory()->create(['role' => 'wali', 'email' => 'farooq@example.com', 'is_active' => true]);

        $response = $this->actingAs($wali)->get(route('wali.invite.show', 'secure-invite-token-456'));

        $response->assertStatus(200);
        $response->assertSee('Amina Seeker');
        $response->assertSee('Father');
        $response->assertSee('Global Nikkah');
        $response->assertSeeText('Accept & Confirm Guardian Connection');
    }

    public function test_wali_accepting_invitation_activates_link_and_notifies_seeker(): void
    {
        Notification::fake();

        $seeker = User::factory()->create(['gender' => 'female', 'name' => 'Amina Seeker']);
        $wali = User::factory()->create(['gender' => 'male', 'name' => 'Father Farooq', 'email' => 'farooq@example.com']);

        $link = WaliLink::create([
            'seeker_user_id' => $seeker->id,
            'wali_name' => 'Father Farooq',
            'wali_email' => 'farooq@example.com',
            'relationship_type' => 'father',
            'permission_level' => 'approve_required',
            'status' => 'pending',
            'invite_token' => 'secure-invite-token-789',
        ]);

        $response = $this->actingAs($wali)->post(route('wali.invite.accept', 'secure-invite-token-789'));

        $response->assertRedirect(route('wali.dashboard'));
        $link->refresh();
        $this->assertEquals('active', $link->status);
        $this->assertEquals($wali->id, $link->wali_user_id);

        Notification::assertSentTo($seeker, WaliConnectionApprovedNotification::class);
    }

    public function test_wali_can_decline_invitation(): void
    {
        $seeker = User::factory()->create(['gender' => 'female']);
        $link = WaliLink::create([
            'seeker_user_id' => $seeker->id,
            'wali_name' => 'Uncle Zaid',
            'wali_email' => 'zaid@example.com',
            'relationship_type' => 'uncle',
            'permission_level' => 'approve_required',
            'status' => 'pending',
            'invite_token' => 'secure-decline-token-999',
        ]);

        $wali = User::factory()->create(['role' => 'wali', 'email' => 'zaid@example.com', 'is_active' => true]);

        $response = $this->actingAs($wali)->post(route('wali.invite.decline', 'secure-decline-token-999'));

        $response->assertRedirect(route('landing'));
        $link->refresh();
        $this->assertEquals('declined', $link->status);
    }

    public function test_landing_page_renders_global_nikkah_branding(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Global');
        $response->assertSee('Nikkah');
        $response->assertDontSee('Nikah Connect');
    }
}
