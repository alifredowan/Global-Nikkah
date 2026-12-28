<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Marriage;
use App\Models\Message;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\WaliLink;
use App\Services\WaliWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MatchIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $groom;

    private User $bride;

    private User $wali;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->groom = $this->seeker('male');
        $this->bride = $this->seeker('female');
        $this->wali = User::factory()->create(['role' => 'wali', 'gender' => 'male', 'is_active' => true]);
    }

    private function seeker(string $gender, array $attributes = []): User
    {
        $user = User::factory()->create(['role' => 'seeker', 'gender' => $gender, 'is_active' => true, 'dob' => '1995-01-01', 'marital_status' => 'never_married', ...$attributes]);
        Profile::create(['user_id' => $user->id, 'wali_required' => $gender === 'female']);

        return $user->fresh();
    }

    private function linkWali(User $ward, string $permission = 'approve_required', string $status = 'active'): WaliLink
    {
        return WaliLink::create([
            'seeker_user_id' => $ward->id, 'wali_user_id' => $this->wali->id, 'wali_email' => $this->wali->email,
            'relationship_type' => 'father', 'permission_level' => $permission, 'status' => $status, 'invite_token' => fake()->uuid(),
        ]);
    }

    private function interest(string $status, string $waliApproval, ?User $recipient = null): Interest
    {
        return Interest::create(['sender_id' => $this->groom->id, 'recipient_id' => ($recipient ?? $this->bride)->id, 'status' => $status, 'wali_approval_status' => $waliApproval]);
    }

    public function test_a_stranger_cannot_record_a_nikah_with_a_member(): void
    {
        $this->actingAs($this->groom)->post(route('marriages.initiate'), ['spouse_id' => $this->bride->id])->assertSessionHas('error');

        $interest = $this->interest('pending', 'not_required');
        $this->post(route('marriages.initiate'), ['spouse_id' => $this->bride->id])->assertSessionHas('error');

        $interest->update(['status' => 'accepted', 'wali_approval_status' => 'pending']);
        $this->post(route('marriages.initiate'), ['spouse_id' => $this->bride->id])->assertSessionHas('error');

        $this->assertSame(0, Marriage::count());
    }

    public function test_only_the_other_side_can_confirm_a_nikah(): void
    {
        $this->interest('accepted', 'approved');
        $this->linkWali($this->groom);
        $this->actingAs($this->groom)->post(route('marriages.initiate'), ['spouse_id' => $this->bride->id])->assertSessionHas('success');
        $marriage = Marriage::sole();

        $this->post(route('marriages.confirm', $marriage))->assertSessionHas('error');
        $this->actingAs($this->wali)->post(route('marriages.confirm', $marriage))->assertSessionHas('error');
        $this->assertSame('never_married', $this->bride->fresh()->marital_status);

        $this->linkWali($this->bride);
        $this->post(route('marriages.confirm', $marriage))->assertSessionHas('success');
        $this->assertSame('married', $this->bride->fresh()->marital_status);

        $this->actingAs($this->groom->fresh())->post(route('marriages.decline', $marriage))->assertSessionHas('error');
        $this->assertSame('confirmed', $marriage->fresh()->status);
    }

    public function test_a_second_open_request_cannot_marry_someone_twice(): void
    {
        $this->interest('accepted', 'approved');
        $other = $this->seeker('female');
        $this->interest('accepted', 'approved', $other);

        $this->actingAs($this->groom);
        foreach ([$this->bride, $other] as $spouse) {
            $this->post(route('marriages.initiate'), ['spouse_id' => $spouse->id])->assertSessionHas('success');
        }

        $this->actingAs($this->bride)->post(route('marriages.confirm', Marriage::where('bride_id', $this->bride->id)->sole()))->assertSessionHas('success');
        $this->actingAs($other)->post(route('marriages.confirm', Marriage::where('bride_id', $other->id)->sole()))->assertSessionHas('error');

        $this->assertSame('never_married', $other->fresh()->marital_status);
    }

    public function test_opening_a_profile_or_chat_link_does_not_skip_the_wali(): void
    {
        $this->linkWali($this->bride);
        $interest = $this->interest('accepted', 'pending');

        foreach ([$this->groom, $this->bride] as $user) {
            $other = $user->is($this->groom) ? $this->bride : $this->groom;
            $this->actingAs($user)->get(route('discovery.show', $other->id))->assertOk();
            $this->get(route('chat.user', $other->id))->assertRedirect(route('discovery.show', $other->id));
        }
        $this->assertSame(0, Conversation::count());

        $this->actingAs($this->wali)->post(route('wali.interests.approve', $interest->id))->assertSessionHas('success');
        $this->assertSame(1, Conversation::count());
    }

    public function test_a_conversation_opened_too_early_stays_closed_until_the_wali_approves(): void
    {
        $this->linkWali($this->bride);
        $interest = $this->interest('accepted', 'pending');
        $conversation = app(WaliWorkflowService::class)->createOrUnlockConversation($interest);

        $this->actingAs($this->groom)->postJson(route('chat.send', $conversation), ['body' => 'Salam'])->assertForbidden();
        Sanctum::actingAs($this->groom);
        $this->postJson("/api/v1/conversations/{$conversation->id}/messages", ['body' => 'Salam'])->assertStatus(422);
        $this->actingAs($this->groom, 'web')->get(route('chat.show', $conversation))->assertOk()->assertSee('once the guardian approves it');
        $this->assertSame(0, Message::count());

        $this->actingAs($this->wali, 'web')->post(route('wali.interests.approve', $interest->id));
        $this->actingAs($this->groom, 'web')->postJson(route('chat.send', $conversation), ['body' => 'Salam'])->assertSuccessful();
    }

    public function test_the_chat_is_with_the_other_seeker_even_when_the_wali_joined_first(): void
    {
        $this->linkWali($this->bride);
        $conversation = Conversation::create(['interest_id' => $this->interest('accepted', 'approved')->id, 'status' => 'active']);
        $conversation->participants()->attach($this->wali->id, ['role' => 'wali_chaperone']);
        $conversation->participants()->attach($this->bride->id, ['role' => 'seeker']);
        $conversation->participants()->attach($this->groom->id, ['role' => 'seeker']);

        foreach ([[$this->groom, $this->bride], [$this->bride, $this->groom]] as [$viewer, $other]) {
            $response = $this->actingAs($viewer)->get(route('chat.show', $conversation))->assertOk();
            $this->assertTrue($response->viewData('otherUser')->is($other));
            $response->assertSee('name="spouse_id" value="'.$other->id.'"', false);
        }
    }

    public function test_a_full_proxy_wali_accepts_for_the_seeker_who_can_still_decline(): void
    {
        $this->linkWali($this->bride, 'full_proxy');
        $this->bride->profile->update(['wali_required' => false]);
        $this->assertTrue(app(WaliWorkflowService::class)->requiresWaliApproval($this->bride->fresh()));
        $interest = $this->interest('pending', 'pending');

        $this->actingAs($this->bride)->get(route('interests.index'))->assertOk()->assertSee('Your guardian answers this one')->assertDontSee('Accept Interest');
        $this->post(route('interests.respond', $interest->id), ['action' => 'accept']);
        $this->assertSame('pending', $interest->fresh()->status);
        Sanctum::actingAs($this->bride);
        $this->postJson("/api/v1/interests/{$interest->id}/respond", ['action' => 'accept'])->assertForbidden();

        $this->actingAs($this->wali, 'web')->post(route('wali.interests.approve', $interest->id));
        $this->assertTrue($interest->fresh()->canChatUnlock());
        $this->assertSame(1, Conversation::count());

        $second = Interest::create(['sender_id' => $this->seeker('male')->id, 'recipient_id' => $this->bride->id, 'status' => 'pending', 'wali_approval_status' => 'pending']);
        $this->actingAs($this->bride, 'web')->post(route('interests.respond', $second->id), ['action' => 'decline']);
        $this->assertSame('declined', $second->fresh()->status);
    }

    public function test_an_ordinary_walis_approval_does_not_accept_for_the_seeker(): void
    {
        $this->linkWali($this->bride);
        $interest = $this->interest('pending', 'pending');

        $this->actingAs($this->wali)->post(route('wali.interests.approve', $interest->id));

        $this->assertSame('pending', $interest->fresh()->status);
        $this->assertSame(0, Conversation::count());
    }

    public function test_a_wali_sees_only_people_who_could_suit_their_ward(): void
    {
        $this->linkWali($this->bride, status: 'pending');

        $this->actingAs($this->wali)->get(route('discovery.index'))->assertRedirect(route('wali.dashboard'));
        $this->get(route('discovery.show', $this->bride->id))->assertRedirect(route('wali.dashboard'));
        Sanctum::actingAs($this->wali);
        $this->getJson('/api/v1/discover')->assertForbidden();
        $this->getJson("/api/v1/profiles/{$this->bride->id}")->assertForbidden();

        WaliLink::query()->update(['status' => 'active']);
        $otherBride = $this->seeker('female');

        $results = $this->actingAs($this->wali, 'web')->get(route('discovery.index'))->assertOk()->viewData('profiles');
        $this->assertSame([$this->groom->id], $results->pluck('user_id')->all());
        $this->get(route('discovery.show', $this->groom->id))->assertOk();
        $this->get(route('discovery.show', $this->bride->id))->assertOk();
        $this->get(route('discovery.show', $otherBride->id))->assertRedirect(route('wali.dashboard'));
    }

    public function test_sending_an_interest_is_not_enough_to_print_someones_biodata(): void
    {
        $interest = $this->interest('pending', 'pending');

        $this->actingAs($this->groom)->get(route('profile.biodata.show', $this->bride->id))->assertRedirect(route('subscription.pricing'));

        $interest->update(['status' => 'accepted']);
        $this->get(route('profile.biodata.show', $this->bride->id))->assertOk();

        $this->bride->blockedUsers()->attach($this->groom->id);
        $this->get(route('profile.biodata.show', $this->bride->id))->assertRedirect(route('discovery.index'));
    }

    public function test_the_api_hides_married_members_and_stores_the_same_answers_as_the_site(): void
    {
        $married = $this->seeker('female', ['marital_status' => 'married']);
        Sanctum::actingAs($this->groom);
        $ids = array_column($this->getJson('/api/v1/discover')->assertOk()->json('data.data'), 'user_id');
        $this->assertContains($this->bride->id, $ids);
        $this->assertNotContains($married->id, $ids);

        foreach (['decline' => 'declined', 'ignore' => 'ignored'] as $action => $status) {
            $interest = Interest::create(['sender_id' => $this->seeker('male')->id, 'recipient_id' => $this->bride->id, 'status' => 'pending', 'wali_approval_status' => 'not_required']);
            Sanctum::actingAs($this->bride);
            $this->postJson("/api/v1/interests/{$interest->id}/respond", ['action' => $action])->assertOk();
            $this->assertSame($status, $interest->fresh()->status);
        }
    }

    public function test_members_with_the_boost_come_first_while_their_plan_is_active(): void
    {
        SubscriptionPlan::updateOrCreate(['slug' => 'premium_plus'], ['name' => 'VIP', 'monthly_price' => 99, 'annual_price' => 99, 'daily_profile_views' => -1, 'daily_interests' => -1, 'profile_boost' => true, 'is_active' => true]);
        $pass = Subscription::create(['user_id' => $this->bride->id, 'plan' => 'premium_plus', 'status' => 'active', 'starts_at' => now()]);
        $this->travel(1)->minutes();
        $newer = $this->seeker('female');
        $order = fn (array $query = []): array => $this->actingAs($this->groom)->get(route('discovery.index', $query))->assertOk()->viewData('profiles')->pluck('user_id')->all();

        $this->assertSame([$this->bride->id, $newer->id], $order());
        $this->assertSame([$newer->id, $this->bride->id], $order(['sort' => 'newest']));
        $this->get(route('discovery.index'))->assertSee('VIP member');

        $pass->update(['ends_at' => now()->subSecond()]);

        $this->assertSame([$newer->id, $this->bride->id], $order());
    }
}
