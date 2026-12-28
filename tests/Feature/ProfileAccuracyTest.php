<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAccuracyTest extends TestCase
{
    use RefreshDatabase;

    public function test_blank_answers_are_never_presented_as_facts(): void
    {
        $viewer = $this->seeker('male');
        $candidate = $this->seeker('female');

        foreach ([[$viewer, route('discovery.show', $candidate->id)], [$candidate, route('profile.biodata')]] as [$reader, $url]) {
            $response = $this->actingAs($reader)->get($url)->assertOk()->assertSee('Not specified');

            foreach (['Fluent Reciter', 'Strictly Halal', 'Strict Halal', 'University Graduate', 'Full-time', 'Respected family', 'Practicing Hijab'] as $invented) {
                $response->assertDontSee($invented);
            }
        }
    }

    public function test_candidate_page_shows_stored_height_employment_and_partner_preferences(): void
    {
        $viewer = $this->seeker('male');
        $candidate = $this->seeker('female', [
            'height_cm' => 165,
            'employment_type' => 'Part-time',
            'partner_preferences' => ['age_min' => 27, 'age_max' => 33],
        ]);

        $this->actingAs($viewer)->get(route('discovery.show', $candidate->id))
            ->assertSee('165 cm (5 ft 5 in)')
            ->assertSee('Part-time')
            ->assertSee('27 to 33 years');
    }

    public function test_discovery_cards_show_the_real_marital_status(): void
    {
        $viewer = $this->seeker('male');
        $this->seeker('female')->update(['marital_status' => 'divorced']);

        $this->actingAs($viewer)->get(route('discovery.index'))->assertOk()->assertSee('Divorced</span>', false);
    }

    public function test_discovery_can_be_filtered_by_one_end_of_the_age_range(): void
    {
        $viewer = $this->seeker('male');
        $this->seeker('female')->update(['name' => 'Older Candidate', 'dob' => now()->subYears(40)]);
        $this->seeker('female')->update(['name' => 'Younger Candidate', 'dob' => now()->subYears(22)]);

        $this->actingAs($viewer)->get(route('discovery.index', ['age_min' => 30]))
            ->assertOk()
            ->assertSee('Older Candidate')
            ->assertDontSee('Younger Candidate');

        $this->get(route('discovery.index', ['age_min' => 40, 'age_max' => 30]))->assertSessionHasErrors('age_min');
    }

    public function test_country_filter_ignores_letter_case(): void
    {
        $viewer = $this->seeker('male');
        $this->seeker('female', ['country' => 'Canada'])->update(['name' => 'Canadian Candidate']);

        $this->actingAs($viewer)->get(route('discovery.index', ['country' => 'canada']))->assertSee('Canadian Candidate');
    }

    public function test_empty_partner_preferences_do_not_count_towards_completeness(): void
    {
        $empty = $this->seeker('male', ['partner_preferences' => ['age_min' => null, 'age_max' => null]]);
        $filled = $this->seeker('male', ['partner_preferences' => ['age_min' => 25, 'age_max' => null]]);

        $this->assertSame(0, $empty->profile->updateCompleteness());
        $this->assertSame(10, $filled->profile->updateCompleteness());
    }

    public function test_profile_can_be_saved_with_siblings_and_upper_age_left_empty(): void
    {
        $user = $this->seeker('male');

        $this->actingAs($user)->post(route('profile.update'), ['siblings_count' => '', 'pref_age_min' => '25', 'pref_age_max' => ''])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.show'));

        $this->assertSame(0, $user->profile->fresh()->siblings_count);
    }

    public function test_error_messages_reach_the_member_after_a_redirect(): void
    {
        $viewer = $this->seeker('male');
        $brother = $this->seeker('male');

        $this->actingAs($viewer)->followingRedirects()->get(route('discovery.show', $brother->id))
            ->assertSee('You can only view candidate profiles of the opposite gender.');
    }

    public function test_checklist_never_claims_an_unlinked_wali_is_connected(): void
    {
        $optional = $this->seeker('male', ['wali_required' => false]);
        $required = $this->seeker('female', ['wali_required' => true]);

        $this->actingAs($optional)->get(route('dashboard'))->assertOk()->assertDontSee('Connect your Wali')->assertSee('/4 Done');
        $this->actingAs($required)->get(route('dashboard'))->assertOk()->assertSee('Connect your Wali')->assertSee('/5 Done');
    }

    public function test_staff_dialogs_are_inside_the_component_that_opens_them(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $html = $this->actingAs($admin)->get(route('admin.staff'))->assertOk()->getContent();

        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $dialogs = (new \DOMXPath($document))->query('//*[contains(@x-data, "showCreateModal")]//*[@x-show="showCreateModal" or @x-show="showEditModal"]');

        $this->assertSame(2, $dialogs->length);
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function seeker(string $gender, array $profile = []): User
    {
        $user = User::factory()->create([
            'role' => 'seeker',
            'gender' => $gender,
            'dob' => now()->subYears(28),
            'marital_status' => 'never_married',
            'is_active' => true,
        ]);
        Profile::create(['user_id' => $user->id, ...$profile]);

        return $user;
    }
}
