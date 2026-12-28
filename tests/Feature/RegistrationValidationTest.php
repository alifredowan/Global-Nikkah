<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function mandatorySeekerFields(): array
    {
        return [
            'name' => ['name'],
            'email' => ['email'],
            'gender' => ['gender'],
            'date of birth' => ['dob'],
            'marital status' => ['marital_status'],
            'password' => ['password'],
            'terms' => ['terms'],
        ];
    }

    #[DataProvider('mandatorySeekerFields')]
    public function test_registration_is_refused_when_a_mandatory_field_is_missing_empty_or_blank(string $field): void
    {
        $missing = $this->validPayload();
        unset($missing[$field]);

        foreach ([$missing, $this->validPayload([$field => '']), $this->validPayload([$field => "  \u{00A0}\u{200B} "])] as $payload) {
            $this->post(route('register'), $payload)->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'name made of punctuation' => ['name', '...'],
            'name with one letter' => ['name', 'A'],
            'name sent as a list' => ['name', ['Fatima']],
            'email without a domain ending' => ['email', 'fatima@localhost'],
            'email sent as a list' => ['email', ['fatima@example.com']],
            'date that does not exist' => ['dob', '31/02/1998'],
            'date over 100 years ago' => ['dob', '01/01/1800'],
            'unknown marital status' => ['marital_status', 'single'],
            'unknown gender' => ['gender', 'other'],
            'password longer than bcrypt reads' => ['password', 'Aa1!'.str_repeat('x', 80)],
        ];
    }

    #[DataProvider('invalidValues')]
    public function test_registration_is_refused_for_invalid_values(string $field, mixed $value): void
    {
        $this->post(route('register'), $this->validPayload([$field => $value]))->assertSessionHasErrors($field);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_phone_is_optional_but_needs_a_country_code_when_given(): void
    {
        $this->post(route('register'), $this->validPayload(['phone' => '4155552671']))
            ->assertSessionHasErrors('phone_country');

        $this->post(route('register'), $this->validPayload(['phone' => '', 'phone_country' => '']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('verification.notice'));
    }

    public function test_guardian_must_state_their_relationship_and_it_is_recorded(): void
    {
        $guardian = $this->validPayload(['role' => 'wali', 'marital_status' => '']);

        $this->post(route('register'), $guardian)->assertSessionHasErrors('relationship_type');

        $this->post(route('register'), [...$guardian, 'relationship_type' => 'father'])->assertSessionHasNoErrors();

        $this->assertSame('father', AuditLog::where('action', 'wali_registered')->firstOrFail()->details['relationship_type']);
    }

    public function test_registration_accepts_names_in_any_alphabet_and_with_apostrophes(): void
    {
        foreach (["Aisha O'Brien", 'ফাতিমা রহমান', 'فاطمة الزهراء'] as $index => $name) {
            $this->post(route('register'), $this->validPayload(['name' => $name, 'email' => "member{$index}@example.com"]))
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('users', 3);
    }

    public function test_previous_input_cannot_break_out_of_the_form_script(): void
    {
        $this->from(route('register'))->post(route('register'), $this->validPayload(['name' => "x', hacked: alert(1), y: '", 'dob' => '']));

        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('hacked: alert(1), y: &#039;&#039;', false)
            ->assertDontSee("name: 'x", false)
            ->assertSee('Please enter your date of birth.');
    }

    public function test_login_is_refused_when_email_or_password_is_blank(): void
    {
        $this->post(route('login'), [])->assertSessionHasErrors(['email', 'password']);
        $this->post(route('login'), ['email' => '   ', 'password' => ''])->assertSessionHasErrors(['email', 'password']);
        $this->post(route('login'), ['email' => ['a@b.com'], 'password' => ['x']])->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_login_is_paused_after_five_failed_attempts_even_with_the_right_password(): void
    {
        $user = User::factory()->create(['role' => 'seeker', 'password' => 'Password123!']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post(route('login'), ['email' => $user->email, 'password' => 'Password123!'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Password123!'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_api_rejects_blank_and_malformed_credentials_without_a_server_error(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => ['a@b.com'], 'password' => ['x']])->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', [])->assertJsonValidationErrors(['email', 'password']);
        $this->postJson('/api/v1/auth/register', ['email' => ['x'], 'phone' => ['y']])->assertUnprocessable();
        $this->postJson('/api/v1/auth/register', $this->validPayload(['name' => ' . ']))->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_api_login_is_paused_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['role' => 'seeker', 'password' => 'Password123!']);

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Password123!'])
            ->assertTooManyRequests()
            ->assertJsonMissingPath('token');
    }

    public function test_password_recovery_rejects_blank_and_malformed_input(): void
    {
        $this->post(route('password.email'), ['email' => ['a@b.com']])->assertSessionHasErrors('email');
        $this->post(route('password.update'), ['email' => '', 'password' => '', 'token' => ''])
            ->assertSessionHasErrors(['email', 'password', 'token']);
        $this->post(route('verification.send'), ['email' => ['a@b.com']])->assertSessionHasErrors('email');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'role' => 'seeker',
            'name' => 'Fatima Zahra',
            'email' => 'fatima@example.com',
            'gender' => 'female',
            'dob' => '15/05/1998',
            'marital_status' => 'never_married',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'terms' => '1',
        ], $overrides);
    }

    public function test_date_of_birth_field_offers_a_calendar(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('datePicker({ minAge: 18, maxAge: 100', false)
            ->assertSee('aria-label="Choose your date of birth"', false)
            ->assertSee('aria-label="Open calendar"', false);
    }
}
