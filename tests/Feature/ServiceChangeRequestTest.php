<?php

namespace Tests\Feature;

use App\Models\ChangeRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceChangeRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'), 'Tests must use SQLite.');

        $this->withoutVite();
    }

    private function serviceRequest(array $overrides = []): ServiceRequest
    {
        return ServiceRequest::create(array_merge([
            'type' => 'thesis_debug',
            'email' => 'student@example.com',
            'details' => 'My Laravel login page returns a 419 error.',
            'token' => Str::random(40),
            'status' => 'paid',
        ], $overrides));
    }

    private function thread(ServiceRequest $serviceRequest): ChangeRequest
    {
        $changeRequest = $serviceRequest->changeRequests()->create([
            'title' => 'Fix chapter 3 diagram',
            'status' => 'pending',
            'last_message_at' => now(),
        ]);

        $changeRequest->messages()->create([
            'user_id' => null,
            'is_admin' => false,
            'body' => 'The diagram is missing the login step.',
        ]);

        return $changeRequest;
    }

    public function test_client_can_open_a_change_request_with_the_token(): void
    {
        $serviceRequest = $this->serviceRequest();

        $response = $this->post(route('services.changes.store', $serviceRequest->token), [
            'title' => 'Fix chapter 3 diagram',
            'body' => 'The diagram is missing the login step.',
        ]);

        $changeRequest = ChangeRequest::firstOrFail();
        $this->assertSame($serviceRequest->id, $changeRequest->service_request_id);
        $this->assertNull($changeRequest->portfolio_id);
        $this->assertNull($changeRequest->user_id);
        $this->assertNull($changeRequest->messages()->firstOrFail()->user_id);
        $response->assertRedirect(route('services.changes.show', [$serviceRequest->token, $changeRequest->id]));
    }

    public function test_thread_is_hidden_behind_another_requests_token(): void
    {
        $owner = $this->serviceRequest();
        $other = $this->serviceRequest(['email' => 'other@example.com']);
        $changeRequest = $this->thread($owner);

        $this->get(route('services.changes.show', [$other->token, $changeRequest->id]))->assertNotFound();
        $this->post(route('services.changes.reply', [$other->token, $changeRequest->id]), [
            'body' => 'Trying to reply on someone else.',
        ])->assertNotFound();

        $this->get(route('services.changes.show', [$owner->token, $changeRequest->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Services/ChangeShow'));
    }

    public function test_client_can_reply_without_logging_in(): void
    {
        $serviceRequest = $this->serviceRequest();
        $changeRequest = $this->thread($serviceRequest);

        $this->post(route('services.changes.reply', [$serviceRequest->token, $changeRequest->id]), [
            'body' => 'Here is the updated screenshot.',
        ])->assertRedirect();

        $this->assertSame(2, $changeRequest->messages()->count());
        $this->assertNull($changeRequest->messages()->latest('id')->first()->user_id);
    }

    public function test_admin_can_list_and_reply_to_a_thesis_thread(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $changeRequest = $this->thread($this->serviceRequest());

        $this->actingAs($admin)->get(route('admin.change-requests.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.change-requests.show', $changeRequest))->assertOk();

        $this->actingAs($admin)->post(route('admin.change-requests.reply', $changeRequest), [
            'body' => 'Updated the diagram, please check.',
        ])->assertRedirect();

        $this->assertSame(2, $changeRequest->messages()->count());
        $this->assertTrue($changeRequest->messages()->latest('id')->first()->is_admin);
    }
}
