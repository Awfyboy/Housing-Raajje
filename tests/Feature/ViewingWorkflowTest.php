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
use Database\Seeders\AppointmentSeeder;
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
            ->assertSee('Pending');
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

    public function test_assigned_staff_can_complete_viewing_and_record_feedback_visible_to_client_and_owner(): void
    {
        $branch = Branch::create([
            'name' => 'Malé Branch',
            'location' => 'male',
            'address' => 'Malé',
        ]);
        $client = Client::factory()->create();
        $owner = Owner::factory()->create();
        $property = $this->createProperty($owner, 'Feedback Home', $branch);
        $application = $this->makeApplication($client, $property);
        $staffUser = User::factory()->staff()->create(['branch_id' => $branch->id]);
        $staff = Staff::create([
            'user_id' => $staffUser->id,
            'employee_number' => 'STAFF-FEEDBACK-001',
            'employment_status' => Staff::STATUS_ACTIVE,
        ]);
        $viewing = Viewing::create([
            'application_id' => $application->id,
            'scheduled_by' => $client->user_id,
            'staff_id' => $staff->id,
            'scheduled_at' => now()->addHour(),
            'status' => Viewing::STATUS_CONFIRMED,
        ]);
        $this->actingAs($staffUser)
            ->get(route('staff.viewings.index'))
            ->assertOk()
            ->assertSee('Record Feedback')
            ->assertDontSee('Mark Completed')
            ->assertDontSee('Save Client Feedback');

        $this->post(route('staff.viewings.feedback', $viewing), [
            'feedback' => [
                $viewing->id => [
                    'rating' => 4,
                    'interested' => '1',
                    'comments' => 'The client liked the property.',
                ],
            ],
        ])->assertForbidden();

        $this->post(route('staff.viewings.complete', $viewing))
            ->assertRedirect(route('staff.viewings.feedback.show', $viewing));

        $this->assertDatabaseHas('viewings', [
            'id' => $viewing->id,
            'status' => Viewing::STATUS_COMPLETED,
        ]);
        $this->assertTrue($viewing->fresh()->completed_at->isToday());
        $this->assertTrue($viewing->fresh()->scheduled_at->isFuture());
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $staffUser->id,
            'action' => 'COMPLETE_VIEWING',
            'entity_type' => 'Viewing',
            'entity_id' => $viewing->id,
        ]);

        $this->get(route('staff.viewings.index'))
            ->assertOk()
            ->assertSee('Record Feedback');

        $this->get(route('staff.viewings.feedback.show', $viewing))
            ->assertOk()
            ->assertSee('Record Client Feedback')
            ->assertSee('Viewing Details')
            ->assertSee($client->full_name)
            ->assertSee($property->title)
            ->assertSee('Viewing Time')
            ->assertSee('Rating')
            ->assertSee('Is the client interested?')
            ->assertSee('Reason for not proceeding')
            ->assertSee('Comments')
            ->assertDontSee('name="client_id"', false)
            ->assertDontSee('name="property_id"', false)
            ->assertDontSee('name="scheduled_at"', false)
            ->assertSeeInOrder([
                'for="viewing-rating"',
                'for="viewing-interested"',
                'for="viewing-reason"',
                'for="viewing-comments"',
                'Save Client Feedback',
            ], false);

        $this->from(route('staff.viewings.feedback.show', $viewing))
            ->post(route('staff.viewings.feedback', $viewing), [
                'feedback' => [
                    $viewing->id => [
                        'rating' => 4,
                        'interested' => '1',
                        'reason_category' => 'too_expensive',
                    ],
                ],
            ])
            ->assertSessionHasErrors("feedback.{$viewing->id}.reason_category");

        $this->from(route('staff.viewings.feedback.show', $viewing))
            ->post(route('staff.viewings.feedback', $viewing), [
                'feedback' => [
                    $viewing->id => [
                        'rating' => 4,
                        'interested' => '0',
                        'comments' => 'The client liked the property but found it expensive.',
                    ],
                ],
            ])
            ->assertSessionHasErrors("feedback.{$viewing->id}.reason_category");

        $this->post(route('staff.viewings.feedback', $viewing), [
            'feedback' => [
                $viewing->id => [
                    'rating' => 4,
                    'interested' => '0',
                    'reason_category' => 'too_expensive',
                    'comments' => 'The client liked the property but found it expensive.',
                ],
            ],
        ])->assertRedirect(route('staff.viewings.feedback.show', $viewing));

        $this->assertDatabaseHas('viewing_feedback', [
            'viewing_id' => $viewing->id,
            'rating' => 4,
            'interested' => 0,
            'reason_category' => 'too_expensive',
            'comments' => 'The client liked the property but found it expensive.',
        ]);
        $this->post(route('staff.viewings.feedback', $viewing), [
            'feedback' => [
                $viewing->id => [
                    'rating' => 1,
                    'interested' => '1',
                    'comments' => 'Attempted to change feedback.',
                ],
            ],
        ])->assertForbidden();

        $this->actingAs($staffUser)
            ->get(route('staff.viewings.feedback.show', $viewing))
            ->assertOk()
            ->assertSee('Feedback recorded. This completed viewing is locked.')
            ->assertDontSee('Update Client Feedback')
            ->assertDontSee('name="viewing-client-'.$viewing->id.'"', false);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $staffUser->id,
            'action' => 'RECORD_VIEWING_FEEDBACK',
            'entity_type' => 'Viewing',
            'entity_id' => $viewing->id,
        ]);

        $this->actingAs($client->user)
            ->get(route('client.schedule.index'))
            ->assertOk()
            ->assertSee('Past and Finished')
            ->assertSee('Completed')
            ->assertSee('Rating:')
            ->assertSee('4/5')
            ->assertSee('Interested:')
            ->assertSee('No')
            ->assertSee('Price: a little expensive')
            ->assertSee('The client liked the property but found it expensive.')
            ->assertDontSee('Record Client Feedback');

        Viewing::create([
            'application_id' => $application->id,
            'scheduled_by' => $client->user_id,
            'staff_id' => $staff->id,
            'scheduled_at' => now()->subDays(2),
            'completed_at' => now()->subDays(2),
            'status' => Viewing::STATUS_COMPLETED,
        ]);

        $otherOwner = Owner::factory()->create();
        $otherProperty = $this->createProperty($otherOwner, 'Other Owner Private Property');
        $otherApplication = $this->makeApplication($client, $otherProperty);

        Viewing::create([
            'application_id' => $otherApplication->id,
            'scheduled_by' => $client->user_id,
            'staff_id' => $staff->id,
            'scheduled_at' => now()->subDays(3),
            'completed_at' => now()->subDays(3),
            'status' => Viewing::STATUS_COMPLETED,
        ]);

        $this->actingAs($owner->user)
            ->get(route('owner.properties.show', $property))
            ->assertOk()
            ->assertSee('Total escorted viewings: 2')
            ->assertSee('50%')
            ->assertSee('Anonymized viewing timeline')
            ->assertSee('Staff notes:')
            ->assertDontSee($client->full_name);

        $this->actingAs($owner->user)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Viewing reports')
            ->assertSee('Total View Counter')
            ->assertSee('2')
            ->assertSee('50%')
            ->assertSee('Price: a little expensive')
            ->assertSee('Anonymized viewing timeline')
            ->assertSee('Visit date')
            ->assertSee('The client liked the property but found it expensive.')
            ->assertSee($property->title)
            ->assertDontSee($otherProperty->title)
            ->assertDontSee($client->full_name);

        $this->actingAs($owner->user)
            ->get(route('owner.viewings.index'))
            ->assertOk()
            ->assertSee('Completed')
            ->assertSee('Rating:')
            ->assertSee('4/5')
            ->assertSee('Interested:')
            ->assertSee('No')
            ->assertSee('Price: a little expensive')
            ->assertSee('The client liked the property but found it expensive.')
            ->assertDontSee('Record Client Feedback');
    }

    public function test_staff_cannot_complete_a_viewing_assigned_to_another_staff_member(): void
    {
        $branch = Branch::create([
            'name' => 'Malé Branch',
            'location' => 'male',
            'address' => 'Malé',
        ]);
        $client = Client::factory()->create();
        $owner = Owner::factory()->create();
        $property = $this->createProperty($owner, 'Restricted Home', $branch);
        $application = $this->makeApplication($client, $property);
        $assignedUser = User::factory()->staff()->create(['branch_id' => $branch->id]);
        $assignedStaff = Staff::create([
            'user_id' => $assignedUser->id,
            'employee_number' => 'STAFF-ASSIGNED-001',
            'employment_status' => Staff::STATUS_ACTIVE,
        ]);
        $otherStaffUser = User::factory()->staff()->create(['branch_id' => $branch->id]);
        Staff::create([
            'user_id' => $otherStaffUser->id,
            'employee_number' => 'STAFF-OTHER-001',
            'employment_status' => Staff::STATUS_ACTIVE,
        ]);
        $viewing = Viewing::create([
            'application_id' => $application->id,
            'scheduled_by' => $client->user_id,
            'staff_id' => $assignedStaff->id,
            'scheduled_at' => now()->subHour(),
            'status' => Viewing::STATUS_CONFIRMED,
        ]);

        $this->actingAs($otherStaffUser)
            ->post(route('staff.viewings.complete', $viewing))
            ->assertNotFound();

        $this->assertDatabaseHas('viewings', [
            'id' => $viewing->id,
            'status' => Viewing::STATUS_CONFIRMED,
        ]);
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

    public function test_appointment_seeder_creates_three_confirmed_male_appointments_for_client_one_idempotently(): void
    {
        $branch = Branch::create([
            'name' => 'Malé Branch',
            'location' => 'male',
            'address' => 'Malé',
        ]);
        $client = Client::factory()->create();
        $client->user->update(['email' => 'client1@housing4raajje.mv']);
        $owner = Owner::factory()->create();
        $staffUser = User::factory()->staff()->create([
            'branch_id' => $branch->id,
            'email' => 'staff1@housing4raajje.mv',
        ]);
        $staff = Staff::create([
            'user_id' => $staffUser->id,
            'employee_number' => 'STAFF-SEED-001',
            'employment_status' => Staff::STATUS_ACTIVE,
        ]);

        for ($index = 1; $index <= 3; $index++) {
            $this->createProperty($owner, "Seeded Malé Property {$index}", $branch);
        }

        $this->seed(AppointmentSeeder::class);

        $viewings = Viewing::query()
            ->with('application.property')
            ->where('scheduled_by', $client->user_id)
            ->get();

        $this->assertCount(3, $viewings);

        foreach ($viewings as $viewing) {
            $this->assertSame(Viewing::STATUS_CONFIRMED, $viewing->status);
            $this->assertSame($staff->id, $viewing->staff_id);
            $this->assertSame($client->id, $viewing->application->client_id);
            $this->assertSame($branch->id, $viewing->application->property->branch_id);
        }

        $this->seed(AppointmentSeeder::class);

        $this->assertDatabaseCount('viewings', 3);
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
