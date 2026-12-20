<?php

namespace Tests\Feature;

use App\Models\Entity\Application;
use App\Models\Entity\Branch;
use App\Models\Entity\Client;
use App\Models\Entity\Owner;
use App\Models\Entity\Property;
use App\Models\Entity\Staff;
use App\Models\Entity\Viewing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_request_a_viewing_only_after_applying_and_schedule_shows_the_request(): void
    {
        $client = Client::factory()->create();
        $owner = Owner::factory()->create();
        $property = $this->createProperty($owner);

        $this->actingAs($client->user)
            ->get(route('client.properties.show', $property))
            ->assertOk()
            ->assertSee('Apply for this Property')
            ->assertDontSee('name="scheduled_at"', false);

        $this->from(route('client.properties.show', $property))
            ->post(route('client.applications.store', $property))
            ->assertRedirect(route('client.properties.show', $property));

        $application = Application::query()->sole();

        $this->get(route('client.properties.show', $property))
            ->assertOk()
            ->assertSee('Request a Viewing')
            ->assertSee('name="scheduled_at"', false);

        $scheduledAt = now()->addDays(2)->setTime(10, 0);

        $this->post(route('client.applications.viewings.store', $application), [
            'scheduled_at' => $scheduledAt->format('Y-m-d H:i:s'),
            'notes' => 'Please call before arriving.',
        ])->assertRedirect(route('client.schedule.index'));

        $viewing = Viewing::query()->sole();

        $this->assertSame($application->id, $viewing->application_id);
        $this->assertSame($client->user_id, $viewing->scheduled_by);
        $this->assertNull($viewing->staff_id);
        $this->assertSame(Viewing::STATUS_SCHEDULED, $viewing->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $client->user_id,
            'action' => 'REQUEST_VIEWING',
            'entity_type' => 'Viewing',
            'entity_id' => $viewing->id,
        ]);

        $this->get(route('client.schedule.index'))
            ->assertOk()
            ->assertSee('Upcoming Viewings')
            ->assertSee($property->title)
            ->assertSee('Awaiting staff assignment');
    }

    public function test_client_schedule_lists_past_viewings_with_application_outcomes(): void
    {
        $client = Client::factory()->create();
        $owner = Owner::factory()->create();
        $upcomingProperty = $this->createProperty($owner, 'Upcoming Home');
        $pastProperty = $this->createProperty($owner, 'Past Home');

        $upcomingApplication = $this->makeApplication($client, $upcomingProperty);
        $pastApplication = $this->makeApplication(
            $client,
            $pastProperty,
            Application::STATUS_REJECTED,
            'The submitted documents could not be verified.'
        );

        Viewing::create([
            'application_id' => $upcomingApplication->id,
            'scheduled_by' => $client->user_id,
            'scheduled_at' => now()->addDay(),
            'status' => Viewing::STATUS_CONFIRMED,
        ]);
        Viewing::create([
            'application_id' => $pastApplication->id,
            'scheduled_by' => $client->user_id,
            'scheduled_at' => now()->subDay(),
            'status' => Viewing::STATUS_COMPLETED,
        ]);

        $this->actingAs($client->user)
            ->get(route('client.schedule.index'))
            ->assertOk()
            ->assertSee('Upcoming Viewings')
            ->assertSee('Past and Finished')
            ->assertSee('Upcoming Home')
            ->assertSee('Past Home')
            ->assertSee('The submitted documents could not be verified.');
    }

    public function test_staff_can_approve_a_pending_application_without_a_viewing(): void
    {
        $branch = Branch::create([
            'name' => 'Malé Branch',
            'location' => 'male',
            'address' => 'Malé',
        ]);
        $client = Client::factory()->create();
        $owner = Owner::factory()->create();
        $property = $this->createProperty($owner, 'Approval Home', $branch);
        $application = $this->makeApplication($client, $property);
        $staffUser = User::factory()->staff()->create(['branch_id' => $branch->id]);

        $this->actingAs($staffUser)
            ->get(route('staff.applications.show', $application))
            ->assertOk()
            ->assertSee('Viewing is optional')
            ->assertSee('Approve Application');

        $this->post(route('staff.applications.approve', $application))
            ->assertRedirect(route('staff.applications.show', $application));

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => Application::STATUS_APPROVED,
            'reviewed_by' => $staffUser->id,
        ]);
        $this->assertDatabaseCount('viewings', 0);
    }

    public function test_receptionist_can_assign_a_client_request_and_staff_and_owner_can_track_it(): void
    {
        $branch = Branch::create([
            'name' => 'Malé Branch',
            'location' => 'male',
            'address' => 'Malé',
        ]);
        $owner = Owner::factory()->create();
        $client = Client::factory()->create();
        $property = $this->createProperty($owner, 'Viewing Home', $branch);
        $application = $this->makeApplication($client, $property);
        $viewing = Viewing::create([
            'application_id' => $application->id,
            'scheduled_by' => $client->user_id,
            'scheduled_at' => now()->addDay(),
            'status' => Viewing::STATUS_SCHEDULED,
        ]);

        $receptionist = User::factory()->receptionist()->create(['branch_id' => $branch->id]);
        $staffUser = User::factory()->staff()->create(['branch_id' => $branch->id]);
        $staff = Staff::create([
            'user_id' => $staffUser->id,
            'employee_number' => 'STAFF-001',
            'employment_status' => Staff::STATUS_ACTIVE,
        ]);

        $this->actingAs($receptionist)
            ->get(route('receptionist.appointments.index', ['staff' => 'unassigned']))
            ->assertOk()
            ->assertSee($property->title)
            ->assertSee('Unassigned');

        $this->put(route('receptionist.appointments.update', $viewing), [
            'staff_id' => $staff->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'notes' => 'Client requested a call.',
        ])->assertRedirect(route('receptionist.appointments.index'));

        $viewing->refresh();
        $this->assertSame($staff->id, $viewing->staff_id);
        $this->assertSame(Viewing::STATUS_CONFIRMED, $viewing->status);

        $this->actingAs($staffUser)
            ->get(route('staff.viewings.index'))
            ->assertOk()
            ->assertSee($property->title)
            ->assertSee($client->full_name);

        $this->actingAs($owner->user)
            ->get(route('owner.viewings.index'))
            ->assertOk()
            ->assertSee($property->title)
            ->assertSee($client->full_name)
            ->assertSee($staffUser->name);
    }

    public function test_client_cannot_request_a_viewing_for_another_clients_application(): void
    {
        $owner = Owner::factory()->create();
        $property = $this->createProperty($owner);
        $application = $this->makeApplication(Client::factory()->create(), $property);
        $otherClient = Client::factory()->create();

        $this->actingAs($otherClient->user)
            ->post(route('client.applications.viewings.store', $application), [
                'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('viewings', 0);
    }

    private function createProperty(Owner $owner, string $title = 'Viewing Property', ?Branch $branch = null): Property
    {
        return Property::create([
            'owner_id' => $owner->id,
            'branch_id' => $branch?->id,
            'title' => $title,
            'description' => 'A viewing workflow test property.',
            'address' => '1 Example Road',
            'location' => 'Malé',
            'monthly_rent' => 10000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'property_type' => 'apartment',
            'status' => Property::STATUS_AVAILABLE,
        ]);
    }

    private function makeApplication(
        Client $client,
        Property $property,
        string $status = Application::STATUS_PENDING,
        ?string $rejectionReason = null
    ): Application {
        return Application::create([
            'client_id' => $client->id,
            'property_id' => $property->id,
            'status' => $status,
            'submitted_at' => now(),
            'reviewed_at' => $status === Application::STATUS_REJECTED ? now() : null,
            'rejection_reason' => $rejectionReason,
        ]);
    }
}
