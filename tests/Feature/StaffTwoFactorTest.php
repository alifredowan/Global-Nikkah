<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class StaffTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.staff_two_factor_required' => true]);
        $this->secret = app(TwoFactorService::class)->generateSecret();
    }

    private function createStaff(string $role = 'super_admin'): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true, 'permissions' => ['manage_reports']]);
    }

    /**
     * @return array{User, array<int, string>}
     */
    private function createStaffWithTwoFactor(string $role = 'super_admin'): array
    {
        $staff = $this->createStaff($role);
        $recoveryCodes = app(TwoFactorService::class)->enable($staff, $this->secret, $this->currentCode());

        // Lets the same clock step be used for the sign in that follows.
        $staff->forceFill(['two_factor_last_timestep' => null])->save();

        return [$staff, $recoveryCodes];
    }

    private function currentCode(): string
    {
        return app(Google2FA::class)->getCurrentOtp($this->secret);
    }

    private function signIn(User $user): void
    {
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_must_set_up_two_step_sign_in_before_anything_else(): void
    {
        $this->signIn($staff = $this->createStaff('moderator'));

        foreach (['admin.dashboard', 'settings.index', 'notifications.index', 'landing'] as $route) {
            $this->get(route($route))->assertRedirect(route('two-factor.show'));
        }
        $this->getJson(route('admin.dashboard'))->assertForbidden();

        $page = $this->get(route('two-factor.show'))->assertOk()->assertSee('<svg', false);
        $secret = Crypt::decryptString(session('two_factor_pending_secret'));
        $page->assertSee(trim(chunk_split($secret, 4, ' ')));

        $this->post(route('two-factor.enable'), ['code' => 'abcdef'])->assertSessionHasErrors('code');
        $this->assertFalse($staff->fresh()->hasTwoFactorEnabled());

        $this->followingRedirects()
            ->post(route('two-factor.enable'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])
            ->assertOk()
            ->assertSee('Save your recovery codes');
        $this->assertTrue($staff->fresh()->hasTwoFactorEnabled());
        $this->get(route('two-factor.show'))->assertDontSee('Save your recovery codes');
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_password_alone_opens_nothing_once_it_is_on(): void
    {
        [$staff] = $this->createStaffWithTwoFactor();
        $this->signIn($staff);

        foreach (['admin.dashboard', 'settings.index', 'two-factor.show', 'landing'] as $route) {
            $this->get(route($route))->assertRedirect(route('two-factor.challenge'));
        }
        $this->post(route('two-factor.disable'), ['current_password' => 'password'])->assertRedirect(route('two-factor.challenge'));
        $this->post(route('two-factor.recovery-codes'), ['current_password' => 'password'])->assertRedirect(route('two-factor.challenge'));
        $this->assertTrue($staff->fresh()->hasTwoFactorEnabled());

        $this->get(route('two-factor.challenge'))->assertOk()->assertDontSee($staff->name);
        $this->post(route('two-factor.verify'), ['code' => $this->currentCode()])->assertRedirect();
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_each_code_works_once(): void
    {
        [$staff] = $this->createStaffWithTwoFactor();
        $service = app(TwoFactorService::class);
        $code = $this->currentCode();

        $this->assertTrue($service->verifyCode($staff, $code));
        $this->assertFalse($service->verifyCode($staff, $code), 'A stale copy of the account must not allow a repeat.');
        $this->assertFalse($service->verifyCode($staff->fresh(), $code));
    }

    public function test_recovery_code_works_once_and_only_its_hash_is_stored(): void
    {
        [$staff, $recoveryCodes] = $this->createStaffWithTwoFactor();
        $row = DB::table('users')->find($staff->id);
        $this->assertStringNotContainsString($recoveryCodes[0], $row->two_factor_recovery_codes);
        $this->assertStringNotContainsString($this->secret, $row->two_factor_secret);

        $this->signIn($staff);
        $this->post(route('two-factor.verify'), ['code' => strtoupper($recoveryCodes[0])])->assertRedirect(route('two-factor.show'));
        $this->get(route('admin.dashboard'))->assertOk();
        $this->assertCount(7, $staff->fresh()->two_factor_recovery_codes);

        $this->post(route('logout'));
        $this->signIn($staff);
        $this->post(route('two-factor.verify'), ['code' => $recoveryCodes[0]])->assertSessionHasErrors('code');
        $this->get(route('admin.dashboard'))->assertRedirect(route('two-factor.challenge'));
    }

    public function test_guessing_is_locked_after_five_wrong_codes(): void
    {
        [$staff] = $this->createStaffWithTwoFactor();
        $this->signIn($staff);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('two-factor.verify'), ['code' => 'wrong'])->assertSessionHasErrors('code');
        }

        $this->post(route('two-factor.verify'), ['code' => $this->currentCode()])->assertSessionHasErrors('code');
        $this->get(route('admin.dashboard'))->assertRedirect(route('two-factor.challenge'));
        $this->assertDatabaseCount('audit_logs', 6);
    }

    public function test_changing_the_setup_needs_the_password(): void
    {
        [$staff, $recoveryCodes] = $this->createStaffWithTwoFactor();
        $this->signIn($staff);
        $this->post(route('two-factor.verify'), ['code' => $this->currentCode()]);

        $this->post(route('two-factor.disable'), ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post(route('two-factor.recovery-codes'), ['current_password' => 'password'])->assertSessionHas('two_factor_recovery_codes');
        $this->assertFalse(app(TwoFactorService::class)->useRecoveryCode($staff, $recoveryCodes[0]));

        $this->post(route('two-factor.disable'), ['current_password' => 'password'])->assertRedirect(route('two-factor.show'));
        $this->assertNull($staff->fresh()->two_factor_secret);
        $this->get(route('admin.dashboard'))->assertRedirect(route('two-factor.show'));
    }

    public function test_api_does_not_give_staff_a_way_around_the_code(): void
    {
        $staff = $this->createStaff();
        $staff->createToken('older-token');
        app(TwoFactorService::class)->enable($staff, $this->secret, $this->currentCode());
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/v1/auth/login', ['email' => $staff->email, 'password' => 'password'])->assertForbidden();
        $this->postJson('/api/v1/auth/login', ['email' => $this->createStaff('moderator')->email, 'password' => 'password'])->assertForbidden();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_only_a_super_admin_can_reset_a_colleague(): void
    {
        config(['auth.staff_two_factor_required' => false]);
        [$colleague] = $this->createStaffWithTwoFactor('moderator');

        $this->actingAs($this->createStaff('moderator'))->post(route('admin.staff.reset-two-factor', $colleague->id))->assertForbidden();
        $this->assertTrue($colleague->fresh()->hasTwoFactorEnabled());

        $this->actingAs($this->createStaff())->post(route('admin.staff.reset-two-factor', $colleague->id))->assertSessionHas('success');
        $this->assertFalse($colleague->fresh()->hasTwoFactorEnabled());
        $this->assertDatabaseHas('audit_logs', ['action' => 'two_factor_reset', 'target_id' => $colleague->id]);
    }

    public function test_console_command_resets_a_locked_out_admin(): void
    {
        [$staff] = $this->createStaffWithTwoFactor();

        $this->artisan('app:reset-two-factor', ['email' => 'nobody@example.test'])->assertFailed();
        $this->artisan('app:reset-two-factor', ['email' => $staff->email])->assertSuccessful();
        $this->assertFalse($staff->fresh()->hasTwoFactorEnabled());
    }

    public function test_members_are_not_asked_for_a_code(): void
    {
        $member = User::factory()->create(['role' => 'seeker', 'gender' => 'male', 'is_active' => true]);
        $this->signIn($member);

        $this->get(route('settings.index'))->assertOk()->assertDontSee('Two-step sign in');
        $this->get(route('two-factor.show'))->assertForbidden();
    }
}
