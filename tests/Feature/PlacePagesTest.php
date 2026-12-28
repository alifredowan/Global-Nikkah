<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlacePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_listed_place_has_a_working_page(): void
    {
        $index = $this->get(route('places.index'))->assertOk();

        foreach (config('places.countries') as $slug => $country) {
            $index->assertSee(route('places.country', $slug));
            $this->get(route('places.country', $slug))
                ->assertOk()
                ->assertSee('Muslim marriage in '.$country['in'])
                ->assertSee($country['source'][1])
                ->assertSee('content="index, follow"', false);

            foreach (array_keys($country['cities']) as $city) {
                $this->get(route('places.city', [$slug, $city]))->assertOk();
            }
        }
    }

    public function test_unknown_places_are_not_found(): void
    {
        $this->get('/muslim-marriage/atlantis')->assertNotFound();
        $this->get('/muslim-marriage/bangladesh/london')->assertNotFound();
    }

    public function test_small_groups_are_never_counted_or_named(): void
    {
        $member = $this->memberIn('Bangladesh', 'Sylhet');

        $this->get(route('places.city', ['bangladesh', 'sylhet']))
            ->assertOk()
            ->assertDontSee('members here')
            ->assertDontSee($member->name)
            ->assertSee('content="noindex, follow"', false);

        $this->get(route('sitemap'))
            ->assertSee('/muslim-marriage/bangladesh</loc>', false)
            ->assertDontSee('/muslim-marriage/bangladesh/sylhet', false);
    }

    public function test_larger_groups_show_a_rounded_count_including_other_spellings(): void
    {
        for ($i = 0; $i < 23; $i++) {
            $this->memberIn($i % 2 ? 'UK' : 'United Kingdom', $i % 2 ? 'london ' : 'London');
        }
        $this->memberIn('United Kingdom', 'London', ['is_active' => false]);
        $this->memberIn('United Kingdom', 'London', ['role' => 'wali']);

        $this->get(route('places.city', ['united-kingdom', 'london']))
            ->assertOk()
            ->assertSee('At least 20 members here')
            ->assertSee('content="index, follow"', false);

        $this->get(route('sitemap'))->assertSee('/muslim-marriage/united-kingdom/london</loc>', false);
    }

    public function test_search_finds_members_who_shortened_their_country(): void
    {
        $viewer = $this->memberIn('Canada', 'Toronto', ['gender' => 'male', 'email_verified_at' => now()]);
        $short = $this->memberIn('UK', 'London', ['gender' => 'female', 'name' => 'Safiyyah Short']);
        $other = $this->memberIn('Canada', 'London', ['gender' => 'female', 'name' => 'Khadija Other']);

        $this->actingAs($viewer)->get(route('discovery.index', ['country' => 'United Kingdom', 'city' => 'London']))
            ->assertOk()
            ->assertSee($short->name)
            ->assertDontSee($other->name);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function memberIn(string $country, string $city, array $attributes = []): User
    {
        $user = User::factory()->create(['role' => 'seeker', 'is_active' => true, 'marital_status' => 'never_married', ...$attributes]);
        Profile::create(['user_id' => $user->id, 'country' => $country, 'city' => $city]);

        return $user;
    }
}
