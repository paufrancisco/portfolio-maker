<?php

namespace Tests\Feature;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MyRequestsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'), 'Tests must use SQLite.');

        $this->withoutVite();
    }

    private function serviceRequest(string $email): ServiceRequest
    {
        return ServiceRequest::create([
            'type' => 'thesis_debug',
            'email' => $email,
            'details' => 'My Laravel login page returns a 419 error.',
            'token' => Str::random(40),
            'status' => 'quoted',
        ]);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/my/requests')->assertRedirect(route('login'));
    }

    public function test_user_sees_only_requests_for_their_email(): void
    {
        $user = User::factory()->create(['email' => 'student@example.com']);
        $mine = $this->serviceRequest('Student@Example.com');
        $this->serviceRequest('someone-else@example.com');

        $this->actingAs($user)
            ->get('/my/requests')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('My/Requests')
                ->has('requests', 1)
                ->where('requests.0.id', $mine->id)
                ->where('requests.0.url', route('services.show', $mine->token))
            );
    }
}
