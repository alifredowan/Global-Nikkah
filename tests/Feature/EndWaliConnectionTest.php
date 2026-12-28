<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Interest;
use App\Models\Profile;
use App\Models\User;
use App\Models\WaliLink;
use App\Notifications\WaliConnectionEndedNotification;
use App\Services\WaliWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EndWaliConnectionTest extends TestCase
{
    use RefreshDatabase;

    private User $seeker;

    private User $suitor;

    private User $wali;

    private WaliLink $link;

    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->seeker = User::factory()->create(['role' => 'seeker', 'gender' => 'female', 'is_active' => true]);
        $this->suitor = User::factory()->create(['role' => 'seeker', 'gender' => 'male', 'is_active' => true]);
        $this->wali = User::factory()->create(['role' => 'wali', 'is_active' => true]);
        Profile::create(['user_id' => $this->seeker->id, 'wali_required' => true]);
        Profile::create(['user_id' => $this->suitor->id]);

        $this->link = $this->linkTo($this->seeker);
        $interest = Interest::create(['sender_id' => $this->suitor->id, 'recipient_id' => $this->seeker->id, 'status' => 'accepted', 'wali_approval_status' => 'approved']);
        $this->conversation = app(WaliWorkflowService::class)->createOrUnlockConversation($interest);
    }

    private function linkTo(User $seeker, string $status = 'active', string $permission = 'approve_required'): WaliLink
    {
        return WaliLink::create([
            'seeker_user_id' => $seeker->id, 'wali_user_id' => $this->wali->id, 'wali_email' => $this->wali->email,
            'relationship_type' => 'father', 'permission_level' => $permission, 'status' => $status, 'invite_token' => fake()->uuid(),
        ]);
    }

    private function waliIsInConversation(): bool
    {
        return ConversationParticipant::where('conversation_id', $this->conversation->id)->where('user_id', $this->wali->id)->exists();
    }

    public function test_a_seeker_can_remove_their_wali_who_then_loses_access_and_is_told(): void
    {
        $this->actingAs($this->wali)->get(route('chat.show', $this->conversation))->assertOk();

        $this->actingAs($this->seeker)->get(route('wali.link'))->assertOk()->assertSee('Remove guardian');
        $this->post(route('wali.link.end', $this->link))->assertSessionHas('success');
        $this->get(route('wali.link'))->assertDontSee('Remove guardian');

        $this->assertSame('revoked', $this->link->fresh()->status);
        Notification::assertSentTo($this->wali, WaliConnectionEndedNotification::class, fn ($notification) => $notification->recipientIsWali);
        Notification::assertNotSentTo($this->seeker, WaliConnectionEndedNotification::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'wali_link_ended', 'user_id' => $this->seeker->id, 'target_id' => $this->link->id]);

        // Opening the inbox or the chat used to add a guardian back in.
        $this->actingAs($this->wali->fresh())->get(route('chat.index'))->assertOk();
        $this->assertNotSame(200, $this->get(route('chat.show', $this->conversation))->status());
        $this->actingAs($this->seeker)->get(route('chat.show', $this->conversation))->assertOk();
        $this->assertFalse($this->waliIsInConversation());
    }

    public function test_a_wali_can_step_down(): void
    {
        $this->actingAs($this->wali)->get(route('wali.dashboard'))->assertOk()->assertSee('Step down');
        $this->post(route('wali.link.end', $this->link))->assertSessionHas('success');

        $this->assertFalse($this->waliIsInConversation());
        Notification::assertSentTo($this->seeker, WaliConnectionEndedNotification::class, fn ($notification) => ! $notification->recipientIsWali);

        $this->post(route('wali.link.end', $this->link))->assertSessionHas('error');
        Notification::assertSentToTimes($this->seeker, WaliConnectionEndedNotification::class, 1);
    }

    public function test_the_wali_stays_in_a_conversation_where_they_still_guard_the_other_side(): void
    {
        $this->linkTo($this->suitor);

        $this->actingAs($this->seeker)->post(route('wali.link.end', $this->link))->assertSessionHas('success');

        $this->assertTrue($this->waliIsInConversation());
    }

    public function test_nobody_else_can_end_the_connection(): void
    {
        $this->actingAs($this->suitor)->post(route('wali.link.end', $this->link))->assertNotFound();

        $this->assertTrue($this->link->fresh()->isActive());
        $this->assertTrue($this->waliIsInConversation());
    }

    public function test_requests_still_wait_for_a_guardian_after_one_is_removed(): void
    {
        $this->actingAs($this->seeker)->post(route('wali.link.end', $this->link));

        $this->assertTrue(app(WaliWorkflowService::class)->requiresWaliApproval($this->seeker->fresh()));
        $this->assertFalse(app(WaliWorkflowService::class)->approveByWali(Interest::sole(), $this->wali));
    }

    public function test_a_seeker_can_withdraw_an_unanswered_invitation(): void
    {
        $this->link->update(['status' => 'pending']);

        $this->actingAs($this->wali)->post(route('wali.link.end', $this->link))->assertSessionHas('error');
        $this->actingAs($this->seeker)->post(route('wali.link.end', $this->link))->assertSessionHas('success', 'Invitation withdrawn.');

        Notification::assertNothingSent();
        $this->actingAs($this->wali)->get(route('wali.invite.show', $this->link->invite_token))->assertSee('no longer open')->assertDontSee('Accept & Confirm', false);
        $this->post(route('wali.invite.accept', $this->link->invite_token))->assertSessionHas('error');
        $this->assertSame('revoked', $this->link->fresh()->status);
    }

    public function test_an_ended_view_only_link_does_not_limit_a_newer_one(): void
    {
        $this->link->update(['permission_level' => 'view_only']);
        $this->actingAs($this->seeker)->post(route('wali.link.end', $this->link));
        $this->linkTo($this->seeker);
        app(WaliWorkflowService::class)->syncWaliToConversations($this->seeker, $this->wali);

        $this->actingAs($this->wali)->postJson(route('chat.send', $this->conversation), ['body' => 'Assalamu alaikum'])->assertSuccessful();
    }
}
