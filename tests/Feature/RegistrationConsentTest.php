<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class RegistrationConsentTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
    }

    private function registration(): array
    {
        return [
            'name' => 'Minta Tanuló', 'email' => 'student@example.test',
            'password' => 'test-password', 'password_confirmation' => 'test-password',
            'privacy_accepted' => '1', 'terms_accepted' => '1',
        ];
    }

    public function test_legal_pages_are_public_and_have_separate_content(): void
    {
        $this->get(route('privacy'))->assertOk()->assertViewIs('adatkezeles')
            ->assertSee('Az adatkezelő adatai')->assertDontSee('A foglalkozások jellege');
        $this->get(route('terms'))->assertOk()->assertViewIs('reszveteli-feltetelek')
            ->assertSee('A foglalkozások jellege')->assertDontSee('Az adatkezelő adatai');
        $this->get('/register')->assertOk()
            ->assertSee('name="privacy_accepted"', false)->assertSee('name="terms_accepted"', false)
            ->assertSee(route('privacy'))->assertSee(route('terms'));
    }

    public function test_each_acceptance_is_required_even_when_browser_validation_is_bypassed(): void
    {
        foreach (['privacy_accepted', 'terms_accepted'] as $field) {
            foreach ([null, '0', 'false'] as $value) {
                $input = $this->registration();
                $input[$field] = $value;
                $this->from('/register')->post('/register', $input)
                    ->assertRedirect('/register')->assertSessionHasErrors($field);
                $this->assertGuest();
                $this->assertDatabaseCount('users', 0);
                $this->assertDatabaseCount('participants', 0);
            }
        }
        Notification::assertNothingSent();
    }

    public function test_registration_stores_server_acceptance_times(): void
    {
        $this->travelTo(now()->startOfSecond());
        $this->post('/register', $this->registration() + [
            'privacy_accepted_at' => '2000-01-01', 'terms_accepted_at' => '2000-01-01',
        ])->assertRedirect('/');
        $user = User::sole();
        $this->assertTrue($user->privacy_accepted_at->equalTo(now()));
        $this->assertTrue($user->terms_accepted_at->equalTo(now()));
    }

    public function test_google_registration_requires_both_acceptances_before_redirect(): void
    {
        Socialite::shouldReceive('driver')->never();
        foreach ([[], ['privacy_accepted' => '1'], ['terms_accepted' => '1']] as $input) {
            $this->from('/register')->post(route('google.register'), $input)
                ->assertRedirect('/register')->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_new_google_identity_cannot_register_through_login_without_acceptance(): void
    {
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'sample-google', 'email' => 'google@example.test', 'email_verified' => true,
        ]));
        $this->withSession(['google.intent' => 'login'])->get(route('google.callback'))
            ->assertRedirect(route('register'))->assertSessionHasErrors(['privacy_accepted', 'terms_accepted']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('participants', 0);
        Notification::assertNothingSent();
    }

    public function test_google_registration_records_acceptance_and_consumes_session_values(): void
    {
        $this->travelTo(now()->startOfSecond());
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'sample-google', 'email' => 'google@example.test', 'email_verified' => true,
        ]));
        $this->post(route('google.register'), ['privacy_accepted' => '1', 'terms_accepted' => '1'])->assertRedirect();
        $this->get(route('google.callback'))->assertRedirect(route('welcome'))
            ->assertSessionMissing('google.consents')->assertSessionMissing('google.intent');
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->privacy_accepted_at->equalTo(now()));
        $this->assertTrue($user->terms_accepted_at->equalTo(now()));
    }

    public function test_starting_google_login_clears_previous_registration_acceptances(): void
    {
        $this->withSession(['google.consents' => ['privacy_accepted' => '1', 'terms_accepted' => '1']])
            ->get(route('google.redirect'))->assertRedirect()->assertSessionHas('google.consents', []);
    }
}
