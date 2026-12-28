<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Interest;
use App\Models\PlatformSetting;
use App\Models\Profile;
use App\Models\Report;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Models\WaliLink;
use App\Services\AccountDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function createSeeker(array $attributes = []): User
    {
        $user = User::factory()->create($attributes + [
            'role' => 'seeker',
            'gender' => 'male',
            'dob' => '1995-02-03',
            'marital_status' => 'never_married',
            'is_active' => true,
        ]);
        Profile::create(['user_id' => $user->id, 'wali_required' => false]);

        return $user;
    }

    private function createConversationFor(User $member): Conversation
    {
        $conversation = Conversation::create(['status' => 'active']);
        foreach ([$member, $this->createSeeker(['gender' => 'female'])] as $participant) {
            ConversationParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $participant->id, 'role' => 'seeker']);
        }

        return $conversation;
    }

    #[DataProvider('viewerRoles')]
    public function test_api_never_returns_another_members_contact_details(string $role): void
    {
        $candidate = $this->createSeeker(['gender' => 'female', 'email' => 'private@example.test', 'phone' => '+8801711111111', 'name' => 'Visible Name']);
        $viewer = $role === 'seeker' ? $this->createSeeker() : User::factory()->create(['role' => 'wali', 'gender' => 'male', 'is_active' => true]);
        Interest::create(['sender_id' => $viewer->id, 'recipient_id' => $candidate->id, 'status' => 'pending', 'wali_approval_status' => 'not_required']);

        if ($role === 'wali') {
            WaliLink::create(['seeker_user_id' => $this->createSeeker(['gender' => 'male'])->id, 'wali_user_id' => $viewer->id, 'relationship_type' => 'father', 'permission_level' => 'view_only', 'status' => 'active']);
        }

        $urls = ['/api/v1/discover', '/api/v1/profiles/'.$candidate->id, '/api/v1/interests'];
        if ($role === 'seeker') {
            $urls[] = '/api/v1/discover/daily-matches';
        }

        foreach ($urls as $url) {
            $response = $this->actingAs($viewer, 'sanctum')->getJson($url)->assertOk();

            $this->assertStringContainsString('Visible Name', $response->getContent(), $url);
            $this->assertStringNotContainsString('private@example.test', $response->getContent(), $url);
            $this->assertStringNotContainsString('+8801711111111', $response->getContent(), $url);
            $this->assertStringNotContainsString('1995-02-0', $response->getContent(), $url);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function viewerRoles(): array
    {
        return ['seeker' => ['seeker'], 'guardian' => ['wali']];
    }

    public function test_api_still_returns_the_owners_own_details(): void
    {
        $user = $this->createSeeker(['email' => 'owner@example.test', 'phone' => '+8801711111111']);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'owner@example.test')
            ->assertJsonPath('user.phone', '+8801711111111')
            ->assertJsonMissingPath('user.password');
    }

    public function test_email_cannot_be_changed_without_the_current_password(): void
    {
        Notification::fake();
        $user = $this->createSeeker(['email' => 'owner@example.test']);
        $details = ['name' => $user->name, 'email' => 'attacker@example.test'];

        $this->actingAs($user)->post(route('settings.profile.update'), $details)->assertSessionHasErrors('current_password');
        $this->actingAs($user)->post(route('settings.profile.update'), $details + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame('owner@example.test', $user->fresh()->email);

        $this->actingAs($user)->post(route('settings.profile.update'), ['name' => $user->name, 'email' => 'OWNER@example.test', 'phone' => '123'])->assertSessionHasNoErrors();
        $this->assertSame('123', $user->fresh()->phone);
    }

    public function test_changing_the_password_signs_out_other_browsers_but_not_this_one(): void
    {
        $user = $this->createSeeker();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
        $this->get(route('settings.index'))->assertOk();

        $this->post(route('settings.password.update'), [
            'current_password' => 'password',
            'password' => 'NewPass1!',
            'password_confirmation' => 'NewPass1!',
        ])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();
        $this->get(route('settings.index'))->assertOk();

        // The same change made from a different browser.
        User::whereKey($user->id)->update(['password' => Hash::make('Another1!')]);
        $this->app['auth']->forgetGuards();
        $this->get(route('settings.index'))->assertRedirect(route('login'));
    }

    public function test_verified_badge_is_removed_when_identity_details_change(): void
    {
        $user = $this->createSeeker(['is_verified' => true]);
        $same = ['name' => $user->name, 'email' => $user->email, 'gender' => 'male', 'dob' => '03/02/1995'];

        $this->actingAs($user)->post(route('settings.profile.update'), ['phone' => '123'] + $same)->assertSessionHasNoErrors();
        $this->assertTrue($user->fresh()->is_verified);

        $this->actingAs($user)->post(route('settings.profile.update'), ['dob' => '03/02/1999'] + $same)->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->is_verified);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'verified_badge_removed']);
    }

    public function test_api_signup_needs_the_captcha_when_it_is_enabled(): void
    {
        config(['services.turnstile.enabled' => true, 'services.turnstile.enabled_in_testing' => true, 'services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
        PlatformSetting::set('turnstile_enabled', true, 'boolean', 'security');
        Http::fake(['*' => Http::response(['success' => false])]);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Bot Account',
            'email' => 'bot@example.com',
            'gender' => 'male',
            'dob' => '01/01/1990',
            'marital_status' => 'never_married',
            'password' => 'Password1!',
        ])->assertUnprocessable()->assertJsonValidationErrors('cf-turnstile-response');

        $this->assertDatabaseMissing('users', ['email' => 'bot@example.com']);
    }

    public function test_staff_can_read_only_reported_conversations_and_each_visit_is_logged(): void
    {
        $member = $this->createSeeker();
        $conversation = $this->createConversationFor($member);
        $withoutPermission = User::factory()->create(['role' => 'moderator', 'is_active' => true, 'permissions' => ['manage_verifications']]);
        $reportsModerator = User::factory()->create(['role' => 'moderator', 'is_active' => true, 'permissions' => ['manage_reports']]);
        $url = route('chat.show', $conversation->id);

        $this->actingAs($reportsModerator)->get($url)->assertRedirect(route('chat.index'));

        Report::create(['reporter_id' => $member->id, 'reported_id' => $conversation->getOtherParticipant($member)->id, 'conversation_id' => $conversation->id, 'reason' => 'harassment', 'status' => 'pending']);

        $this->actingAs($withoutPermission)->get($url)->assertRedirect(route('chat.index'));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'conversation_viewed_by_staff']);

        $this->actingAs($reportsModerator)->get($url)->assertOk()->assertSee('reviewing this conversation as staff')->assertDontSee('id="chat-send-form"', false);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $reportsModerator->id, 'action' => 'conversation_viewed_by_staff', 'target_id' => $conversation->id]);

        $this->actingAs($reportsModerator)->postJson(route('chat.send', $conversation->id), ['body' => 'Hello'])->assertForbidden();
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_identity_documents_are_encrypted_on_disk_and_readable_by_reviewers(): void
    {
        Storage::fake('local');
        $user = $this->createSeeker();
        $upload = UploadedFile::fake()->image('passport.jpg');
        $original = $upload->getContent();

        $this->actingAs($user)->post(route('profile.verification.submit'), ['document_type' => 'passport', 'document' => $upload])->assertSessionHasNoErrors();

        $verification = VerificationRequest::firstOrFail();
        $this->assertStringNotContainsString($original, Storage::disk('local')->get($verification->document_path));

        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $response = $this->actingAs($admin)->get(route('admin.verifications.documents', [$verification->id, 'document']))->assertOk();
        $this->assertSame($original, $response->getContent());
        $this->assertStringContainsString('image/jpeg', $response->headers->get('Content-Type'));
    }

    public function test_command_encrypts_older_documents_once(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('verifications/old.pdf', '%PDF-1.4 old document');
        $verification = VerificationRequest::create(['user_id' => $this->createSeeker()->id, 'document_type' => 'passport', 'document_path' => 'verifications/old.pdf', 'status' => 'approved']);
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);

        $this->artisan('app:encrypt-verification-documents')->expectsOutputToContain('Encrypted 1')->assertSuccessful();
        $this->artisan('app:encrypt-verification-documents')->expectsOutputToContain('Encrypted 0')->assertSuccessful();

        $this->assertStringNotContainsString('old document', Storage::disk('local')->get('verifications/old.pdf'));
        $this->assertSame('%PDF-1.4 old document', $this->actingAs($admin)->get(route('admin.verifications.documents', [$verification->id, 'document']))->getContent());
    }

    public function test_deleting_an_account_removes_the_blurred_photo_copies(): void
    {
        Storage::fake('private');
        $this->app->useStoragePath(sys_get_temp_dir().'/global-nikkah-test-'.uniqid());
        $user = $this->createSeeker();
        $photo = $user->profile->photos()->create(['file_path' => 'profile-photos/x.jpg', 'is_primary' => true, 'moderation_status' => 'approved']);
        $blurredCopy = storage_path('app/blurred-photos/blurred_'.$photo->id.'.jpg');
        mkdir(dirname($blurredCopy), 0755, true);
        file_put_contents($blurredCopy, 'blurred');

        app(AccountDeletionService::class)->delete($user, 'Leaving');

        $this->assertFileDoesNotExist($blurredCopy);
    }
}
