<?php

namespace Tests\Feature;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MeetingScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'), 'Tests must use SQLite.');

        $this->withoutVite();
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function serviceRequest(array $overrides = []): ServiceRequest
    {
        return ServiceRequest::create(array_merge([
            'type' => 'thesis_debug',
            'email' => 'student@example.com',
            'phone' => '0917 123 4567',
            'details' => 'My Laravel login page returns a 419 error.',
            'token' => Str::random(40),
            'status' => 'paid',
        ], $overrides));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
            'meeting_at' => '2026-12-21T14:00',
        ], $overrides);
    }

    public function test_admin_can_schedule_a_call(): void
    {
        $serviceRequest = $this->serviceRequest();

        $this->actingAs($this->admin())
            ->post(route('admin.requests.schedule', $serviceRequest), $this->payload())
            ->assertRedirect();

        $fresh = $serviceRequest->fresh();
        $this->assertSame('https://meet.google.com/abc-defg-hij', $fresh->meeting_url);
        $this->assertSame('2026-12-21 14:00', $fresh->meeting_at->timezone('Asia/Manila')->format('Y-m-d H:i'));
    }

    public function test_non_admin_cannot_schedule(): void
    {
        $serviceRequest = $this->serviceRequest();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.requests.schedule', $serviceRequest), $this->payload())
            ->assertForbidden();

        $this->assertNull($serviceRequest->fresh()->meeting_url);
    }

    public function test_schedule_validates_link_and_time(): void
    {
        $serviceRequest = $this->serviceRequest();

        $this->actingAs($this->admin())
            ->post(route('admin.requests.schedule', $serviceRequest), $this->payload(['meeting_url' => 'not a url']))
            ->assertSessionHasErrors('meeting_url');

        $this->actingAs($this->admin())
            ->post(route('admin.requests.schedule', $serviceRequest), $this->payload(['meeting_at' => 'tomorrow']))
            ->assertSessionHasErrors('meeting_at');
    }

    public function test_client_can_request_a_reschedule_with_the_token(): void
    {
        $serviceRequest = $this->serviceRequest();
        $this->actingAs($this->admin())
            ->post(route('admin.requests.schedule', $serviceRequest), $this->payload());
        auth()->logout();

        $this->post(route('services.reschedule', $serviceRequest->token), ['note' => 'I have a class at that time.'])
            ->assertRedirect(route('services.show', $serviceRequest->token));

        $fresh = $serviceRequest->fresh();
        $this->assertNotNull($fresh->reschedule_requested_at);
        $this->assertSame('I have a class at that time.', $fresh->reschedule_note);
    }

    public function test_reschedule_needs_a_scheduled_call_and_a_note(): void
    {
        $unscheduled = $this->serviceRequest();

        $this->post(route('services.reschedule', $unscheduled->token), ['note' => 'Another time please.'])
            ->assertStatus(422);

        $scheduled = $this->serviceRequest(['meeting_url' => 'https://meet.google.com/a', 'meeting_at' => now()->addDay()]);

        $this->post(route('services.reschedule', $scheduled->token), ['note' => ''])
            ->assertSessionHasErrors('note');
    }

    public function test_new_schedule_clears_the_pending_reschedule(): void
    {
        $serviceRequest = $this->serviceRequest([
            'meeting_url' => 'https://meet.google.com/a',
            'meeting_at' => now()->addDay(),
            'reschedule_requested_at' => now(),
            'reschedule_note' => 'Another time please.',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.requests.schedule', $serviceRequest), $this->payload());

        $fresh = $serviceRequest->fresh();
        $this->assertNull($fresh->reschedule_requested_at);
        $this->assertNull($fresh->reschedule_note);
    }

    public function test_client_page_shows_the_meeting(): void
    {
        $serviceRequest = $this->serviceRequest([
            'meeting_url' => 'https://meet.google.com/a',
            'meeting_at' => now()->addDay(),
        ]);

        $this->get(route('services.show', $serviceRequest->token))
            ->assertInertia(fn (Assert $page) => $page
                ->where('serviceRequest.meeting_url', 'https://meet.google.com/a')
                ->where('serviceRequest.reschedule_pending', false)
            );
    }
}
