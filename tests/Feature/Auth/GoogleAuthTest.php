<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'), 'Tests must use SQLite.');

        $this->withoutVite();
    }

    private function mockGoogle(string $email, bool $verified = true, string $name = 'Student One'): void
    {
        $google = new SocialiteUser();
        $google->map(['id' => '123', 'name' => $name, 'email' => $email]);
        $google->setRaw(['email_verified' => $verified]);
        $google->user = ['email_verified' => $verified];

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->andReturn($google);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_login_redirects_to_admin_login(): void
    {
        $this->get('/login')->assertRedirect('/admin/login');
    }

    public function test_redirect_goes_to_google(): void
    {
        config([
            'services.google.client_id' => 'id',
            'services.google.client_secret' => 'secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        $response = $this->get(route('auth.google'));

        $response->assertRedirect();
        $this->assertStringContainsString('accounts.google.com', $response->headers->get('Location'));
    }

    public function test_new_client_is_created_verified_and_sent_to_requests(): void
    {
        $this->mockGoogle('Student@Example.com');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/my/requests');
        $this->assertAuthenticated();

        $user = User::where('email', 'student@example.com')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse((bool) $user->is_admin);
    }

    public function test_existing_user_is_linked_case_insensitively(): void
    {
        $existing = User::factory()->create(['email' => 'student@example.com']);
        $this->mockGoogle('STUDENT@example.com');

        $this->get(route('auth.google.callback'));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame(1, User::count());
    }

    public function test_unverified_google_email_is_refused(): void
    {
        $this->mockGoogle('student@example.com', verified: false);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_unverified_password_account_loses_its_password_on_link(): void
    {
        $existing = User::factory()->unverified()->create([
            'email' => 'student@example.com',
            'password' => 'attacker-chosen',
        ]);
        $this->mockGoogle('student@example.com');

        $this->get(route('auth.google.callback'));
        $this->post('/logout');

        $existing->refresh();
        $this->assertNotNull($existing->email_verified_at);
        $this->post('/login', ['email' => 'student@example.com', 'password' => 'attacker-chosen']);
        $this->assertGuest();
    }

    public function test_admin_is_sent_to_admin_area(): void
    {
        $admin = User::factory()->create(['email' => 'boss@example.com']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->mockGoogle('boss@example.com');

        $this->get(route('auth.google.callback'))->assertRedirect('/admin');
    }
}
