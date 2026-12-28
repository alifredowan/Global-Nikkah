<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use App\Notifications\AccountReinstatedNotification;
use App\Notifications\AccountWarningNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MemberModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $moderator;

    private User $member;

    private User $reporter;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->moderator = User::factory()->create(['role' => 'moderator', 'is_active' => true, 'permissions' => ['manage_reports']]);
        $this->member = User::factory()->create(['role' => 'seeker', 'gender' => 'male', 'name' => 'Reported Member', 'is_active' => true, 'is_verified' => true]);
        $this->reporter = User::factory()->create(['role' => 'seeker', 'gender' => 'female', 'name' => 'Hidden Reporter', 'is_active' => true]);
    }

    private function report(User $reported, string $reason = 'money_request'): Report
    {
        return Report::create(['reporter_id' => $this->reporter->id, 'reported_id' => $reported->id, 'reason' => $reason, 'details' => 'Secret detail', 'status' => 'pending']);
    }

    public function test_a_warning_tells_the_member_why_without_naming_the_reporter(): void
    {
        $this->member->update(['notification_preferences' => ['email_notifications' => false]]);
        $report = $this->report($this->member);

        $this->actingAs($this->moderator)->post(route('admin.reports.action', $report), ['action' => 'warn'])->assertSessionHas('success');
        $this->post(route('admin.reports.action', $report), ['action' => 'warn'])->assertSessionHas('error');

        $this->assertTrue($this->member->fresh()->is_active);
        Notification::assertSentToTimes($this->member, AccountWarningNotification::class, 1);
        Notification::assertSentTo($this->member, AccountWarningNotification::class, function (AccountWarningNotification $notification, array $channels): bool {
            $content = $notification->toMail($this->member)->render().json_encode($notification->toArray($this->member));

            $this->assertSame(['mail', 'database'], $channels);
            $this->assertStringContainsString('You asked another member for money or gifts.', $content);
            $this->assertStringNotContainsString('Hidden Reporter', $content);
            $this->assertStringNotContainsString('Secret detail', $content);

            return true;
        });
    }

    public function test_an_unknown_report_reason_is_not_repeated_to_the_member(): void
    {
        $data = (new AccountWarningNotification('typed by the reporter'))->toArray($this->member);

        $this->assertStringContainsString(Report::WARNING_MESSAGES['other'], $data['message']);
        $this->assertStringNotContainsString('typed by the reporter', $data['message']);
    }

    public function test_a_report_cannot_suspend_a_staff_account(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
        $report = $this->report($admin);

        $this->actingAs($this->moderator)->post(route('admin.reports.action', $report), ['action' => 'suspend'])->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertSame('pending', $report->fresh()->status);
    }

    public function test_a_moderator_can_find_suspend_and_reopen_a_member(): void
    {
        $this->actingAs($this->moderator)->get(route('admin.members', ['search' => 'reported mem']))
            ->assertOk()->assertSee('Reported Member')->assertDontSee('Hidden Reporter');
        $this->get(route('admin.members', ['search' => $this->reporter->email]))->assertSee('Hidden Reporter')->assertDontSee('Reported Member');

        $this->post(route('admin.members.suspend', $this->member->id))->assertSessionHasErrors('reason');
        $this->member->createToken('phone');
        $this->post(route('admin.members.suspend', $this->member->id), ['reason' => 'Asked for money twice'])->assertSessionHas('success');

        $this->assertTrue($this->member->fresh()->isSuspended());
        $this->assertSame(0, $this->member->tokens()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'member_suspended', 'target_id' => $this->member->id, 'user_id' => $this->moderator->id]);
        $this->get(route('admin.members', ['status' => 'suspended']))->assertSee('Reported Member')->assertDontSee('Hidden Reporter');
        $this->get(route('admin.members.show', $this->member->id))->assertOk()->assertSee('Asked for money twice')->assertSee('Reopen account');

        $this->post(route('admin.members.reinstate', $this->member->id))->assertSessionHas('success');

        $this->assertTrue($this->member->fresh()->is_active);
        Notification::assertSentTo($this->member, AccountReinstatedNotification::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'member_reinstated', 'target_id' => $this->member->id]);
    }

    public function test_an_account_the_member_closed_is_not_shown_as_suspended(): void
    {
        $this->member->update(['is_active' => false, 'deactivation_reason' => 'Taking a break']);

        $this->actingAs($this->moderator)->get(route('admin.members', ['status' => 'suspended']))->assertDontSee('Reported Member');
        $this->get(route('admin.members', ['status' => 'paused']))->assertSee('Reported Member');

        $this->post(route('admin.members.suspend', $this->member->id), ['reason' => 'Fake profile']);
        $this->assertTrue($this->member->fresh()->isSuspended());
    }

    public function test_only_staff_who_handle_reports_can_use_the_members_page_and_never_on_staff(): void
    {
        $photoModerator = User::factory()->create(['role' => 'moderator', 'is_active' => true, 'permissions' => ['manage_verifications']]);

        foreach ([$photoModerator, $this->reporter] as $user) {
            $this->actingAs($user)->get(route('admin.members'))->assertForbidden();
            $this->get(route('admin.members.show', $this->member->id))->assertForbidden();
            $this->post(route('admin.members.suspend', $this->member->id), ['reason' => 'x'])->assertForbidden();
            $this->post(route('admin.members.reinstate', $this->member->id))->assertForbidden();
            $this->post(route('admin.members.gender', $this->member->id), ['gender' => 'female'])->assertForbidden();
        }

        $this->actingAs($this->moderator)->get(route('admin.members', ['search' => $photoModerator->email]))->assertSee('No members found');
        $this->get(route('admin.members.show', $photoModerator->id))->assertNotFound();
        $this->post(route('admin.members.suspend', $photoModerator->id), ['reason' => 'x'])->assertNotFound();
        $this->assertTrue($photoModerator->fresh()->is_active);
        $this->assertTrue($this->member->fresh()->is_active);
    }

    public function test_a_member_cannot_change_their_gender_but_staff_can_correct_it(): void
    {
        $this->actingAs($this->member)->get(route('settings.index'))->assertOk()->assertDontSee('name="gender"', false);
        $this->post(route('settings.profile.update'), ['name' => $this->member->name, 'email' => $this->member->email, 'gender' => 'female'])->assertSessionHasNoErrors();
        $this->assertSame('male', $this->member->fresh()->gender);

        $this->actingAs($this->moderator)->post(route('admin.members.gender', $this->member->id), ['gender' => 'female'])->assertSessionHas('success');

        $this->assertSame('female', $this->member->fresh()->gender);
        $this->assertFalse((bool) $this->member->fresh()->is_verified);
        $this->assertDatabaseHas('audit_logs', ['action' => 'member_gender_corrected', 'target_id' => $this->member->id]);
    }

    public function test_a_member_without_a_gender_can_set_it_once(): void
    {
        $this->member->update(['gender' => null]);
        $data = ['name' => $this->member->name, 'email' => $this->member->email];

        $this->actingAs($this->member->fresh())->post(route('settings.profile.update'), [...$data, 'gender' => 'female'])->assertSessionHasNoErrors();
        $this->assertSame('female', $this->member->fresh()->gender);

        $this->actingAs($this->member->fresh())->post(route('settings.profile.update'), [...$data, 'gender' => 'male']);
        $this->assertSame('female', $this->member->fresh()->gender);
    }
}
