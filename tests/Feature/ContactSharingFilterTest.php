<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContactSharingFilterTest extends TestCase
{
    use RefreshDatabase;

    private const HIDDEN = '[Phone Number Hidden]';

    private User $groom;

    private User $bride;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->groom = $this->createSeeker('male');
        $this->bride = $this->createSeeker('female');
    }

    private function createSeeker(string $gender): User
    {
        $user = User::factory()->create(['role' => 'seeker', 'gender' => $gender, 'is_active' => true]);
        Profile::create(['user_id' => $user->id]);

        return $user->fresh();
    }

    private function createConversation(): Conversation
    {
        $interest = Interest::create([
            'sender_id' => $this->groom->id,
            'recipient_id' => $this->bride->id,
            'status' => 'accepted',
            'wali_approval_status' => 'not_required',
        ]);
        $conversation = Conversation::create(['interest_id' => $interest->id, 'status' => 'active']);
        $conversation->participants()->attach([$this->groom->id => ['role' => 'seeker'], $this->bride->id => ['role' => 'seeker']]);

        return $conversation;
    }

    public function test_number_in_bangla_digits_is_hidden_and_the_sender_is_told(): void
    {
        $conversation = $this->createConversation();

        $this->actingAs($this->groom)
            ->postJson(route('chat.send', $conversation), ['body' => 'আমার নাম্বার ০১৭১২৩৪৫৬৭৮'])
            ->assertOk()
            ->assertJsonPath('message.body', 'আমার নাম্বার '.self::HIDDEN)
            ->assertJsonPath('message.is_flagged', true);

        $this->assertDatabaseHas('messages', ['body' => 'আমার নাম্বার '.self::HIDDEN, 'is_flagged' => true]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'message_flagged', 'user_id' => $this->groom->id]);
    }

    public function test_number_split_over_messages_is_caught_unless_the_other_person_replied_or_time_passed(): void
    {
        $conversation = $this->createConversation();
        $send = fn (User $user, string $body) => $this->actingAs($user)->postJson(route('chat.send', $conversation), ['body' => $body])->assertOk()->json('message.body');

        $this->assertSame('01712', $send($this->groom, '01712'));
        $this->assertSame(self::HIDDEN, $send($this->groom, '345678'));

        $send($this->bride, 'How old are you?');
        $this->assertSame('28', $send($this->groom, '28'));

        $send($this->bride, 'Salam');
        $this->assertSame('50000', $send($this->groom, '50000'));
        $this->travel(11)->minutes();
        $this->assertSame('1998', $send($this->groom, '1998'));
    }

    public function test_api_messages_use_the_same_filter(): void
    {
        $conversation = $this->createConversation();
        Sanctum::actingAs($this->groom);

        $this->postJson("/api/v1/conversations/{$conversation->id}/messages", ['body' => '01712'])->assertCreated();
        $this->postJson("/api/v1/conversations/{$conversation->id}/messages", ['body' => '345678'])
            ->assertCreated()
            ->assertJsonPath('data.body', self::HIDDEN);

        $this->assertDatabaseHas('audit_logs', ['action' => 'message_flagged']);
    }

    public function test_note_sent_with_an_interest_is_filtered(): void
    {
        $this->actingAs($this->groom)
            ->post(route('interests.send', $this->bride->id), ['note' => 'Salam, call zero one seven one two three four five six seven eight'])
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'We hid part of your note'));

        $this->assertSame('Salam, call '.self::HIDDEN, Interest::sole()->message_note);
        $this->assertDatabaseHas('audit_logs', ['action' => 'interest_note_flagged']);
    }

    public function test_api_interest_note_is_filtered_and_an_empty_note_stays_empty(): void
    {
        Sanctum::actingAs($this->groom);

        $this->postJson("/api/v1/interests/{$this->bride->id}", ['note' => 'mail me: zayd@example.com'])
            ->assertCreated()
            ->assertJsonPath('data.message_note', 'mail me: [Contact Info Hidden]');
        $this->postJson('/api/v1/interests/'.$this->createSeeker('female')->id)->assertCreated()->assertJsonPath('data.message_note', null);
        $this->assertSame(0, Message::count());
    }
}
