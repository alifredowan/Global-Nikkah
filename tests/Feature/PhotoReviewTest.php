<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\Photo;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\PhotoReviewedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PhotoReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private User $match;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Notification::fake();

        $this->member = $this->createSeeker('female');
        $this->match = $this->createSeeker('male');
        $this->moderator = User::factory()->create(['role' => 'moderator', 'is_active' => true, 'permissions' => ['manage_verifications']]);

        // The strongest right to see someone's photo: both sides accepted.
        Interest::create([
            'sender_id' => $this->match->id,
            'recipient_id' => $this->member->id,
            'status' => 'accepted',
            'wali_approval_status' => 'not_required',
        ]);
    }

    private function createSeeker(string $gender): User
    {
        $user = User::factory()->create(['role' => 'seeker', 'gender' => $gender, 'is_active' => true]);
        Profile::create(['user_id' => $user->id]);

        return $user->fresh();
    }

    private function uploadPhoto(): Photo
    {
        $this->actingAs($this->member)
            ->post(route('profile.photos.upload'), ['photo' => UploadedFile::fake()->image('me.jpg', 300, 300)])
            ->assertSessionHasNoErrors();

        return $this->member->profile->photos()->latest('id')->firstOrFail();
    }

    private function assertHiddenFrom(?User $viewer, Photo $photo): void
    {
        $viewer ? $this->actingAs($viewer) : auth()->logout();

        $this->get(route('photos.view', $photo))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    private function assertShownTo(User $viewer, Photo $photo): void
    {
        $this->assertStringNotContainsString('svg', (string) $this->actingAs($viewer)->get(route('photos.view', $photo))->assertOk()->headers->get('Content-Type'));
    }

    public function test_new_photo_is_hidden_from_everyone_but_the_owner_and_photo_checkers(): void
    {
        $photo = $this->uploadPhoto();
        $this->assertSame(Photo::PENDING, $photo->moderation_status);

        $this->assertHiddenFrom($this->match, $photo);
        $this->assertHiddenFrom(null, $photo);
        $this->assertHiddenFrom(User::factory()->create(['role' => 'moderator', 'is_active' => true, 'permissions' => ['manage_reports']]), $photo);
        $this->assertShownTo($this->member, $photo);
        $this->assertShownTo($this->moderator, $photo);

        $this->actingAs($this->match)->get(route('discovery.show', $this->member))->assertOk()->assertDontSee(route('photos.view', $photo));
        $this->actingAs($this->member)->get(route('profile.show'))->assertSee('Being checked');
    }

    public function test_api_leaves_out_photos_that_are_not_approved(): void
    {
        $photo = $this->uploadPhoto();
        Sanctum::actingAs($this->match);

        $this->getJson("/api/v1/profiles/{$this->member->id}")->assertOk()->assertJsonCount(0, 'user.profile.photos')->assertJsonPath('user.profile.primary_photo', null);

        $photo->update(['moderation_status' => Photo::APPROVED]);
        $this->getJson("/api/v1/profiles/{$this->member->id}")->assertOk()->assertJsonCount(1, 'user.profile.photos')->assertJsonMissingPath('user.profile.photos.0.reviewed_by');
    }

    public function test_approving_a_photo_shows_it_and_tells_the_member(): void
    {
        $photo = $this->uploadPhoto();

        $this->actingAs($this->moderator)->get(route('admin.photos'))->assertOk()->assertSee($this->member->name);
        $this->post(route('admin.photos.approve', $photo))->assertSessionHas('success');

        $this->assertShownTo($this->match, $photo);
        $this->actingAs($this->match)->get(route('discovery.show', $this->member))->assertSee(route('photos.view', $photo));
        $this->assertSame($this->moderator->id, $photo->fresh()->reviewed_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'photo_approved', 'target_id' => $photo->id, 'user_id' => $this->moderator->id]);
        Notification::assertSentTo($this->member, PhotoReviewedNotification::class, fn ($notification) => $notification->rejectionReason === null);
    }

    public function test_rejecting_needs_a_reason_and_hides_the_photo(): void
    {
        $first = $this->uploadPhoto();
        $second = $this->uploadPhoto();
        $this->actingAs($this->moderator)->post(route('admin.photos.approve', $first));
        $this->post(route('admin.photos.approve', $second));
        $this->assertTrue($first->fresh()->is_primary);

        $this->post(route('admin.photos.reject', $first))->assertSessionHasErrors('reason');
        $this->post(route('admin.photos.reject', $first), ['reason' => 'made-up'])->assertSessionHasErrors('reason');
        $this->post(route('admin.photos.reject', $first), ['reason' => 'group'])->assertSessionHasNoErrors();

        $this->assertHiddenFrom($this->match, $first);
        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary, 'Another approved photo takes its place.');
        $this->actingAs($this->member)->get(route('profile.show'))->assertSee(Photo::REJECTION_REASONS['group']);
        Notification::assertSentTo($this->member, PhotoReviewedNotification::class, fn ($notification, $channels) => $notification->rejectionReason === 'group' && in_array('mail', $channels, true));
    }

    public function test_rejection_message_can_be_rendered(): void
    {
        $notification = new PhotoReviewedNotification('unclear');

        $this->assertStringContainsString(Photo::REJECTION_REASONS['unclear'], (string) $notification->toMail($this->member)->render());
        $this->assertSame(route('profile.show'), $notification->toArray($this->member)['action_url']);
    }

    public function test_photo_waiting_for_a_check_cannot_replace_the_main_photo(): void
    {
        $approved = $this->uploadPhoto();
        $this->actingAs($this->moderator)->post(route('admin.photos.approve', $approved));
        $waiting = $this->uploadPhoto();

        $this->post(route('profile.photos.primary', $waiting->id))->assertSessionHasErrors('photo');
        $this->assertTrue($approved->fresh()->is_primary);

        $this->delete(route('profile.photos.delete', $approved->id));
        $this->assertTrue($waiting->fresh()->is_primary);
        $this->assertNull($this->member->profile->fresh()->primaryPhoto);
    }

    public function test_photos_from_before_checks_stay_visible_and_are_listed_for_a_check(): void
    {
        $photo = $this->uploadPhoto();
        $photo->update(['moderation_status' => Photo::APPROVED]);

        $this->assertShownTo($this->match, $photo);
        $this->actingAs($this->moderator)->get(route('admin.photos', ['tab' => 'unchecked']))->assertSee($this->member->name);

        $this->post(route('admin.photos.approve', $photo));
        $this->get(route('admin.photos', ['tab' => 'unchecked']))->assertDontSee($this->member->name);
        Notification::assertNothingSentTo($this->member);
    }

    public function test_only_staff_who_check_photos_can_use_the_page(): void
    {
        $photo = $this->uploadPhoto();
        $reportsOnly = User::factory()->create(['role' => 'moderator', 'is_active' => true, 'permissions' => ['manage_reports']]);

        foreach ([$this->member, $reportsOnly] as $user) {
            $this->actingAs($user)->get(route('admin.photos'))->assertForbidden();
            $this->post(route('admin.photos.approve', $photo))->assertForbidden();
            $this->post(route('admin.photos.reject', $photo), ['reason' => 'other'])->assertForbidden();
        }

        $this->assertSame(Photo::PENDING, $photo->fresh()->moderation_status);
    }
}
