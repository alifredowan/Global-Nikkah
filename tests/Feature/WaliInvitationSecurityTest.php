<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\User;
use App\Models\WaliLink;
use App\Notifications\WaliConnectionApprovedNotification;
use App\Services\WaliWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WaliInvitationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $seeker;

    private User $wali;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->seeker = User::factory()->create(['role' => 'seeker', 'gender' => 'female', 'name' => 'Amina Seeker', 'is_active' => true]);
        $this->wali = User::factory()->create(['role' => 'wali', 'gender' => 'male', 'is_active' => true]);
    }

    private function invite(): WaliLink
    {
        return app(WaliWorkflowService::class)->linkWali($this->seeker, 'father', 'approve_required', 'Father', $this->wali->email);
    }

    public function test_a_guest_holding_the_link_learns_nothing_and_cannot_answer(): void
    {
        $link = $this->invite();

        $this->get(route('wali.invite.show', $link->invite_token))
            ->assertOk()
            ->assertDontSee('Amina Seeker')
            ->assertDontSee($this->wali->email)
            ->assertSee(route('login'));
        $this->post(route('wali.invite.accept', $link->invite_token))->assertRedirect(route('login'));
        $this->post(route('wali.invite.decline', $link->invite_token))->assertRedirect(route('login'));

        $this->assertSame('pending', $link->fresh()->status);
    }

    public function test_another_member_or_the_seeker_cannot_use_the_link(): void
    {
        $link = $this->invite();
        $stranger = User::factory()->create(['role' => 'wali', 'is_active' => true]);

        foreach ([$stranger, $this->seeker] as $user) {
            $this->actingAs($user)->get(route('wali.invite.show', $link->invite_token))->assertForbidden()->assertDontSee('Accept & Confirm');
            $this->post(route('wali.invite.accept', $link->invite_token))->assertForbidden();
            $this->post(route('wali.invite.decline', $link->invite_token))->assertForbidden();
        }

        $link->refresh();
        $this->assertSame('pending', $link->status);
        $this->assertSame($this->wali->id, $link->wali_user_id);
        Notification::assertNotSentTo($this->seeker, WaliConnectionApprovedNotification::class);
    }

    public function test_the_invited_wali_can_accept_once_and_the_link_cannot_end_the_connection(): void
    {
        $link = $this->invite();

        $this->actingAs($this->wali)->get(route('wali.dashboard'))->assertOk()->assertSee(route('wali.invite.show', $link->invite_token));
        $this->get(route('wali.invite.show', $link->invite_token))->assertOk()->assertSee('Amina Seeker');
        $this->post(route('wali.invite.accept', $link->invite_token))->assertRedirect(route('wali.dashboard'));
        $this->post(route('wali.invite.decline', $link->invite_token))->assertSessionHas('error');

        $this->assertSame('active', $link->fresh()->status);
    }

    public function test_a_declined_invitation_cannot_be_accepted_later(): void
    {
        $link = $this->invite();

        $this->actingAs($this->wali)->post(route('wali.invite.decline', $link->invite_token))->assertRedirect(route('landing'));
        $this->post(route('wali.invite.accept', $link->invite_token))->assertSessionHas('error');

        $this->assertSame('declined', $link->fresh()->status);
    }

    public function test_an_invitation_expires_and_the_seeker_can_send_a_new_one(): void
    {
        $link = $this->invite();

        $this->travel(13)->days();
        $this->assertFalse($link->fresh()->isExpired());

        $this->travel(1)->days();
        $this->actingAs($this->wali)->get(route('wali.invite.show', $link->invite_token))
            ->assertSee('This invitation has expired')
            ->assertDontSeeText('Accept & Confirm Guardian Connection');
        $this->post(route('wali.invite.accept', $link->invite_token))->assertSessionHas('error');
        $this->assertSame('pending', $link->fresh()->status);

        $this->actingAs($this->seeker)->post(route('wali.link.store'), [
            'relationship_type' => 'father',
            'permission_level' => 'approve_required',
            'wali_name' => 'Father',
            'wali_email' => $this->wali->email,
        ])->assertSessionHasNoErrors();

        $newLink = WaliLink::where('seeker_user_id', $this->seeker->id)->sole();
        $this->assertNotSame($link->invite_token, $newLink->invite_token);
        $this->assertFalse($newLink->isExpired());
    }

    public function test_a_pending_or_declined_wali_does_not_see_the_seekers_interests(): void
    {
        $link = $this->invite();
        $suitor = User::factory()->create(['role' => 'seeker', 'gender' => 'male', 'name' => 'Private Suitor', 'is_active' => true]);
        Interest::create(['sender_id' => $suitor->id, 'recipient_id' => $this->seeker->id, 'status' => 'pending', 'wali_approval_status' => 'pending']);

        foreach (['pending' => false, 'declined' => false, 'active' => true] as $status => $isVisible) {
            $link->update(['status' => $status]);
            $response = $this->actingAs($this->wali)->get(route('wali.dashboard'))->assertOk();
            $isVisible ? $response->assertSee('Private Suitor') : $response->assertDontSee('Private Suitor');
        }
    }

    public function test_signing_in_does_not_accept_an_invitation_for_the_wali(): void
    {
        $link = $this->invite();
        $link->update(['wali_user_id' => null]);

        app(WaliWorkflowService::class)->autoLinkWaliUser($this->wali);

        $link->refresh();
        $this->assertSame($this->wali->id, $link->wali_user_id);
        $this->assertSame('pending', $link->status);
    }
}
