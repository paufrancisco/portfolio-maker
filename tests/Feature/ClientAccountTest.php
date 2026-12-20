<?php

namespace Tests\Feature;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'), 'Tests must use SQLite.');

        $this->withoutVite();
        Storage::fake('s3');
    }

    private function submit(string $email): void
    {
        $this->post(route('services.store'), [
            'type' => 'thesis_debug',
            'email' => $email,
            'phone' => '0917 123 4567',
            'details' => 'My Laravel login page returns a 419 error.',
        ]);
    }

    public function test_request_creates_a_verified_client_account(): void
    {
        $this->submit('Student@Example.com');

        $user = User::where('email', 'student@example.com')->firstOrFail();
        $this->assertSame('studen', $user->username);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse((bool) $user->is_admin);
        $this->assertSame(1, ServiceRequest::count());
    }

    public function test_username_gets_a_number_when_taken(): void
    {
        $this->submit('student@example.com');
        $this->submit('student2@other.com');

        $this->assertSame('studen2', User::where('email', 'student2@other.com')->value('username'));
    }

    public function test_existing_account_is_left_untouched(): void
    {
        $existing = User::factory()->create(['email' => 'student@example.com']);
        $hash = $existing->password;

        $this->submit('STUDENT@example.com');

        $this->assertSame(1, User::count());
        $this->assertSame($hash, $existing->fresh()->password);
        $this->assertNull($existing->fresh()->username);
    }

    public function test_client_can_log_in_with_username_or_email(): void
    {
        $user = User::factory()->create(['email' => 'student@example.com', 'username' => 'studen']);

        $this->post('/login', ['login' => 'studen', 'password' => 'password'])
            ->assertRedirect('/my/requests');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');

        $this->post('/login', ['login' => 'STUDENT@example.com', 'password' => 'password'])
            ->assertRedirect('/my/requests');
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_refused(): void
    {
        User::factory()->create(['username' => 'studen']);

        $this->post('/login', ['login' => 'studen', 'password' => 'nope'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_admin_logging_in_here_goes_to_admin_area(): void
    {
        $admin = User::factory()->create(['email' => 'boss@example.com']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->post('/login', ['login' => 'boss@example.com', 'password' => 'password'])
            ->assertRedirect('/admin');
    }

    public function test_generated_password_is_hashed(): void
    {
        $this->submit('student@example.com');

        $stored = User::where('email', 'student@example.com')->value('password');
        $this->assertTrue(Hash::isHashed($stored));
    }
}
