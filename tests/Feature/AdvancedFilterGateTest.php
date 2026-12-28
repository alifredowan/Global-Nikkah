<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\SavedSearch;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SavedSearchAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdvancedFilterGateTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = $this->seeker('male', 'Searching Member');
        $this->seeker('female', 'Hanafi Candidate', ['sect_madhhab' => 'Sunni - Hanafi', 'prayer_frequency' => '5x_daily', 'country' => 'Italy']);
        $this->seeker('female', 'Maliki Candidate', ['sect_madhhab' => 'Sunni - Maliki', 'prayer_frequency' => 'rarely', 'country' => 'Spain']);
    }

    private function seeker(string $gender, string $name, array $profile = []): User
    {
        $user = User::factory()->create([
            'role' => 'seeker', 'gender' => $gender, 'name' => $name, 'is_active' => true,
            'dob' => now()->subYears(28)->toDateString(), 'marital_status' => 'never_married',
        ]);
        Profile::create(['user_id' => $user->id, ...$profile]);

        return $user->fresh();
    }

    private function givePremium(): User
    {
        Subscription::create(['user_id' => $this->member->id, 'plan' => 'premium', 'status' => 'active', 'starts_at' => now()]);

        return $this->member = $this->member->fresh();
    }

    /**
     * @return array<int, string>
     */
    private function resultNames(array $filters): array
    {
        return $this->actingAs($this->member)->get(route('discovery.index', $filters))->assertOk()
            ->viewData('profiles')->map(fn (Profile $profile): string => $profile->user->name)->sort()->values()->all();
    }

    public function test_sect_and_prayer_filters_only_work_on_a_plan_that_has_them(): void
    {
        $this->assertCount(2, $this->resultNames(['sect' => 'Sunni - Hanafi']));
        $this->assertCount(2, $this->resultNames(['prayer_frequency' => '5x_daily']));
        $this->assertSame(['Maliki Candidate'], $this->resultNames(['sect' => 'Sunni - Hanafi', 'country' => 'Spain']));

        $this->givePremium();

        $this->assertSame(['Hanafi Candidate'], $this->resultNames(['sect' => 'Sunni - Hanafi']));
        $this->assertSame(['Hanafi Candidate'], $this->resultNames(['prayer_frequency' => '5x_daily']));
    }

    public function test_free_members_see_where_to_get_the_filters_instead_of_the_fields(): void
    {
        $this->actingAs($this->member)->get(route('discovery.index'))
            ->assertDontSee('name="sect"', false)
            ->assertSee('Searching by sect and prayer comes with a paid pass.');

        $this->givePremium();

        $this->actingAs($this->member)->get(route('discovery.index'))
            ->assertSee('name="sect"', false)
            ->assertDontSee('comes with a paid pass');
    }

    public function test_the_api_applies_the_same_rule_and_says_what_it_ignored(): void
    {
        Sanctum::actingAs($this->member);
        $this->getJson('/api/v1/discover?sect='.urlencode('Sunni - Hanafi'))
            ->assertOk()->assertJsonCount(2, 'data.data')->assertJsonPath('ignored_filters', ['sect']);

        Sanctum::actingAs($this->givePremium());
        $this->getJson('/api/v1/discover?sect='.urlencode('Sunni - Hanafi'))
            ->assertOk()->assertJsonCount(1, 'data.data')->assertJsonPath('ignored_filters', []);
    }

    public function test_saved_searches_keep_only_the_filters_in_the_members_plan(): void
    {
        $this->actingAs($this->member)->post(route('discovery.save-search'), ['title' => 'Italy', 'country' => 'Italy', 'sect' => 'Sunni - Hanafi']);
        $this->assertSame(['country' => 'Italy'], SavedSearch::sole()->filters);

        $this->post(route('discovery.save-search'), ['title' => 'Sect only', 'sect' => 'Sunni - Hanafi'])->assertSessionHas('error');
        $this->assertSame(1, SavedSearch::count());
    }

    public function test_alerts_for_an_older_search_follow_the_current_plan(): void
    {
        SavedSearch::create(['user_id' => $this->member->id, 'title' => 'Sect only', 'filters' => ['sect' => 'Sunni - Hanafi'], 'alerts_enabled' => true]);
        SavedSearch::create(['user_id' => $this->member->id, 'title' => 'Italy too', 'filters' => ['country' => 'Italy', 'sect' => 'Sunni - Maliki'], 'alerts_enabled' => true]);
        $candidate = $this->seeker('female', 'New Candidate', ['sect_madhhab' => 'Sunni - Hanafi', 'country' => 'Italy']);

        app(SavedSearchAlertService::class)->notifyFor($candidate);
        $this->assertSame(['Italy too'], $this->member->notifications()->get()->pluck('data.saved_search_title')->all());

        $this->member->notifications()->delete();
        $this->givePremium();

        app(SavedSearchAlertService::class)->notifyFor($candidate);
        $this->assertSame(['Sect only'], $this->member->notifications()->get()->pluck('data.saved_search_title')->all());
    }
}
