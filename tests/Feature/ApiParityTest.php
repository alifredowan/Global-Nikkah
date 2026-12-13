<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Interest;
use App\Models\Profile;
use App\Models\User;
use App\Models\WaliLink;
use App\Notifications\InterestReceivedNotification;
use App\Notifications\InterestRespondedNotification;
use App\Notifications\NewChatMessageNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_seeker_cannot_send_interest_via_api(): void
    {
        $wali = User::factory()->create(['role' => 'wali', 'gender' => 'male']);
        $candidate = $this->createSeeker('female');

        Sanctum::actingAs($wali);

        $this->postJson("/api/v1/interests/{$candidate->id}")->assertForbidden();
        $this->assertDatabaseCount('interests', 0);
    }

    public function test_api_interest_notifies_recipient_and_their_wali(): void
    {
        Notification::fake();
        $sender = $this->createSeeker('male');
        $recipient = $this->createSeeker('female');
        $wali = $this->linkWali($recipient);

        Sanctum::actingAs($sender);

        $this->postJson("/api/v1/interests/{$recipient->id}")->assertCreated();

        Notification::assertSentTo($recipient, InterestReceivedNotification::class);
        Notification::assertSentTo($wali, InterestReceivedNotification::class);
    }

    public function test_api_interest_response_notifies_sender(): void
    {
        Notification::fake();
        $sender = $this->createSeeker('male');
        $recipient = $this->createSeeker('female');
        $interest = Interest::create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'status' => 'pending',
            'wali_approval_status' => 'not_required',
        ]);

        Sanctum::actingAs($recipient);

        $this->postJson("/api/v1/interests/{$interest->id}/respond", ['action' => 'accept'])
            ->assertOk()
            ->assertJson(['chat_unlocked' => true]);

        Notification::assertSentTo($sender, InterestRespondedNotification::class);
    }

    public function test_api_blocks_viewing_same_gender_profile(): void
    {
        $viewer = $this->createSeeker('male');
        $sameGender = $this->createSeeker('male');

        Sanctum::actingAs($viewer);

        $this->getJson("/api/v1/profiles/{$sameGender->id}")->assertForbidden();
    }

    public function test_view_only_wali_cannot_send_message_via_api(): void
    {
        [$conversation, , , $wali] = $this->createChaperonedConversation('view_only');

        Sanctum::actingAs($wali);

        $this->postJson("/api/v1/conversations/{$conversation->id}/messages", ['body' => 'Assalamu Alaikum'])
            ->assertForbidden();
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_api_message_notifies_other_participants(): void
    {
        Notification::fake();
        [$conversation, $sender, $recipient, $wali] = $this->createChaperonedConversation('approve_required');

        Sanctum::actingAs($sender);

        $this->postJson("/api/v1/conversations/{$conversation->id}/messages", ['body' => 'Assalamu Alaikum'])
            ->assertCreated();

        Notification::assertSentTo($recipient, NewChatMessageNotification::class);
        Notification::assertSentTo($wali, NewChatMessageNotification::class);
        Notification::assertNotSentTo($sender, NewChatMessageNotification::class);
    }

    private function createSeeker(string $gender): User
    {
        $user = User::factory()->create([
            'role' => 'seeker',
            'gender' => $gender,
            'is_verified' => true,
            'is_active' => true,
        ]);

        Profile::create(['user_id' => $user->id, 'wali_required' => false]);

        return $user;
    }

    private function linkWali(User $seeker, string $permissionLevel = 'approve_required'): User
    {
        $wali = User::factory()->create(['role' => 'wali', 'gender' => 'male', 'is_active' => true]);

        WaliLink::create([
            'seeker_user_id' => $seeker->id,
            'wali_user_id' => $wali->id,
            'wali_name' => $wali->name,
            'wali_email' => $wali->email,
            'relationship_type' => 'father',
            'permission_level' => $permissionLevel,
            'status' => 'active',
            'invite_token' => Str::random(32),
        ]);

        return $wali;
    }

    /**
     * @return array{0: Conversation, 1: User, 2: User, 3: User}
     */
    private function createChaperonedConversation(string $waliPermissionLevel): array
    {
        $sender = $this->createSeeker('male');
        $recipient = $this->createSeeker('female');
        $wali = $this->linkWali($recipient, $waliPermissionLevel);

        $interest = Interest::create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'status' => 'accepted',
            'wali_approval_status' => 'approved',
        ]);

        $conversation = Conversation::create(['interest_id' => $interest->id, 'status' => 'active']);

        ConversationParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $sender->id, 'role' => 'seeker']);
        ConversationParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $recipient->id, 'role' => 'seeker']);
        ConversationParticipant::create(['conversation_id' => $conversation->id, 'user_id' => $wali->id, 'role' => 'wali_chaperone']);

        return [$conversation, $sender, $recipient, $wali];
    }
}
