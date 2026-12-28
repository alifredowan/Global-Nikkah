<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLegalPagesAndFooterTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_policy_page_loads_successfully(): void
    {
        $response = $this->get(route('privacy'));

        $response->assertStatus(200);
        $response->assertSee('Privacy Policy');
        $response->assertSee('Default Photo Blur');
        $response->assertSee('Guardian Transparency');
        $response->assertSee('Right to Erasure');
        $response->assertSee('Cookies &amp; Local Storage', false);
    }

    public function test_terms_of_service_page_loads_successfully(): void
    {
        $response = $this->get(route('terms'));

        $response->assertStatus(200);
        $response->assertSee('Terms of Service');
        $response->assertSee('Nikah Only');
        $response->assertSee('Wali Respect');
        $response->assertSee('Single Pass Model');
    }

    public function test_about_us_page_loads_successfully(): void
    {
        $response = $this->get(route('about'));

        $response->assertStatus(200);
        $response->assertSee('Our Sacred Mission');
        $response->assertSee('Built for');
        $response->assertSee('Surah Ar-Rum');
        $response->assertSee('Wali Chaperoning');
        $response->assertDontSee('thousands');
        $response->assertDontSee('Every serious candidate');
    }

    public function test_safety_page_is_public_and_easy_to_find(): void
    {
        $this->get(route('safety'))
            ->assertOk()
            ->assertSee('Asks for money, gifts or gift cards')
            ->assertSee('ID checks are optional')
            ->assertSee('safety@globalnikah.com');

        $this->get(route('landing'))->assertSee(route('safety'));
        $this->get(route('contact'))->assertSee(route('safety'));
    }

    public function test_contact_and_safety_page_loads_successfully(): void
    {
        $response = $this->get(route('contact'));

        $response->assertStatus(200);
        $response->assertSee('Contact &amp; Safety', false);
        $response->assertSee('support@globalnikah.com');
        $response->assertSee('safety@globalnikah.com');
    }

    public function test_unified_footer_is_visible_on_landing_page_with_dedicated_three_links(): void
    {
        $response = $this->get(route('landing'));

        $response->assertStatus(200);
        $response->assertSee('Global Nikkah');
        $response->assertSee(route('privacy'));
        $response->assertSee(route('terms'));
        $response->assertSee(route('about'));
        $response->assertSee(route('contact'));
        $response->assertSee('cookie-consent-banner');
        $response->assertSee('Essential only');
        $response->assertSee('Cookie settings');
    }

    public function test_unified_footer_is_visible_for_authenticated_users(): void
    {
        $user = User::factory()->create([
            'role' => 'seeker',
            'is_active' => true,
            'is_verified' => true,
            'email_verified_at' => now(),
        ]);

        Profile::create([
            'user_id' => $user->id,
            'city' => 'Dhaka',
            'country' => 'Bangladesh',
            'sect_madhhab' => 'Sunni - Hanafi',
            'prayer_frequency' => '5x_daily',
            'completeness_percentage' => 85,
        ]);

        $response = $this->actingAs($user)->get(route('settings.index'));

        $response->assertStatus(200);
        $response->assertSee('Global Nikkah');
        $response->assertSee(route('privacy'));
        $response->assertSee(route('terms'));
        $response->assertSee(route('about'));
        $response->assertSee(route('contact'));
        $response->assertDontSee('id="footer-cookie-settings"', false);
        $response->assertSee('Cookie &amp; Tracking Preferences', false);
        $response->assertSee('data-open-cookie-settings', false);
    }

    public function test_footer_links_match_the_visitor(): void
    {
        $celebration = route('marriages.celebration');
        $wali = User::factory()->create(['role' => 'wali', 'is_active' => true]);

        $this->get(route('contact'))
            ->assertSee('Begin with bismillah.')
            ->assertSee(route('register', ['role' => 'wali']))
            ->assertSeeInOrder(['Explore', 'By country and city', 'Pricing', 'Help', 'Staying safe', 'About us'])
            ->assertDontSee('Prays five times a day')
            ->assertDontSee($celebration);

        $this->get(route('login'))->assertDontSee('Begin with bismillah.');

        $this->actingAs($wali)->get(route('contact'))
            ->assertSee('Requests to review')
            ->assertDontSee('Begin with bismillah.')
            ->assertDontSee('Explore');
    }

    public function test_landing_page_hides_member_counts_while_the_community_is_small(): void
    {
        User::factory()->count(5)->create(['role' => 'seeker', 'is_active' => true]);

        $this->get(route('landing'))->assertOk()->assertDontSee('Active Seekers')->assertDontSee('ID Verified');
    }

    public function test_landing_page_renders_real_trust_metrics_from_database(): void
    {
        PlatformSetting::set('landing_stats_minimum_members', 5, 'integer', 'general');

        // 5 Seekers: 3 verified, 2 unverified (60% verified rate)
        User::factory()->count(3)->create([
            'role' => 'seeker',
            'is_active' => true,
            'is_verified' => true,
        ]);
        User::factory()->count(2)->create([
            'role' => 'seeker',
            'is_active' => true,
            'is_verified' => false,
        ]);

        // 2 Wali Accounts
        User::factory()->count(2)->create([
            'role' => 'wali',
            'is_active' => true,
        ]);

        $response = $this->get(route('landing'));

        $response->assertStatus(200);

        // Real active seekers count
        $response->assertSee('Active Seekers');
        $response->assertSee('5');

        // Real ID verified percentage (3/5 = 60%)
        $response->assertSee('ID Verified');
        $response->assertSee('60');

        // Real Wali accounts count
        $response->assertSee('Free Wali Accounts');
        $response->assertSee('2');

        // Ensure fake dummy text is completely gone
        $response->assertDontSee('50k+');
    }
}
