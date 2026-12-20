<?php

namespace Tests\Feature;

use App\Enums\BranchLocations;
use App\Enums\UserRoles;
use App\Models\Entity\Branch;
use App\Models\Entity\Owner;
use App\Models\Entity\Property;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_submit_follow_up_and_reopen_one_inquiry_ticket(): void
    {
        $branch = $this->createBranch('Malé Branch');
        $client = User::factory()->create(['role' => UserRoles::CLIENT]);
        $receptionist = User::factory()->receptionist()->create(['branch_id' => $branch->id]);
        $staff = User::factory()->staff()->create(['branch_id' => $branch->id]);

        $this->actingAs($client)
            ->post(route('client.inquiries.store'), [
                'subject' => 'Application status',
                'category' => 'Application Inquiry',
                'branch_id' => $branch->id,
                'priority' => 'normal',
                'description' => 'Please provide an update on my application.',
            ])
            ->assertRedirect();

        $ticket = SupportTicket::sole();
        $this->assertSame(SupportTicket::STATUS_OPEN, $ticket->status);
        $this->assertSame($client->id, $ticket->user_id);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => 'created',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $client->id,
            'action' => 'CREATE_INQUIRY',
            'entity_type' => 'SupportTicket',
            'entity_id' => $ticket->id,
        ]);

        $this->actingAs($receptionist)
            ->get(route('receptionist.inquiries.index'))
            ->assertOk()
            ->assertSee($ticket->subject);

        $this->post(route('receptionist.inquiries.assign', $ticket), [
            'assigned_to' => $staff->id,
        ])->assertRedirect(route('receptionist.inquiries.show', $ticket));

        $ticket->refresh();
        $this->assertSame($staff->id, $ticket->assigned_to);
        $this->assertSame(SupportTicket::STATUS_ESCALATED, $ticket->status);
        $this->assertSame(UserRoles::STAFF->value, $ticket->escalated_to_role);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => 'escalated',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $receptionist->id,
            'action' => 'ESCALATE_INQUIRY',
            'entity_type' => 'SupportTicket',
            'entity_id' => $ticket->id,
        ]);

        $this->post(route('staff.support.status', $ticket), [
            'status' => SupportTicket::STATUS_IN_PROGRESS,
        ])->assertRedirect(route('staff.support.show', $ticket));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $staff->id,
            'action' => 'UPDATE_INQUIRY_STATUS',
            'entity_type' => 'SupportTicket',
            'entity_id' => $ticket->id,
        ]);

        $this->actingAs($staff)
            ->post(route('staff.support.reply', $ticket), [
                'message' => 'We are reviewing your application.',
            ])
            ->assertRedirect(route('staff.support.show', $ticket));

        $this->assertDatabaseHas('ticket_messages', [
            'ticket_id' => $ticket->id,
            'sender_id' => $staff->id,
            'message' => 'We are reviewing your application.',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $staff->id,
            'action' => 'CREATE_INQUIRY_MESSAGE',
            'entity_type' => 'TicketMessage',
        ]);

        $this->post(route('staff.support.status', $ticket), [
            'status' => SupportTicket::STATUS_RESOLVED,
        ])->assertRedirect(route('staff.support.show', $ticket));

        $ticket->refresh();
        $this->assertSame(SupportTicket::STATUS_RESOLVED, $ticket->status);
        $this->assertSame($staff->id, $ticket->resolved_by);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $staff->id,
            'action' => 'RESOLVE_INQUIRY',
            'entity_type' => 'SupportTicket',
            'entity_id' => $ticket->id,
        ]);

        $this->actingAs($client)
            ->get(route('client.inquiries.show', $ticket))
            ->assertOk()
            ->assertSee('We are reviewing your application.')
            ->assertSee('resolved');

        $this->post(route('client.inquiries.reopen', $ticket))
            ->assertRedirect(route('client.inquiries.show', $ticket));

        $ticket->refresh();
        $this->assertSame(SupportTicket::STATUS_OPEN, $ticket->status);
        $this->assertNull($ticket->resolved_at);
        $this->assertNull($ticket->resolved_by);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => 'reopened',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $client->id,
            'action' => 'REOPEN_INQUIRY',
            'entity_type' => 'SupportTicket',
            'entity_id' => $ticket->id,
        ]);
        $this->assertDatabaseCount('support_tickets', 1);
    }

    public function test_receptionist_cannot_view_another_branch_ticket(): void
    {
        $firstBranch = $this->createBranch('Malé Branch');
        $otherBranch = $this->createBranch('Villingili Branch', BranchLocations::VILLINGILI);
        $client = User::factory()->create(['role' => UserRoles::CLIENT]);
        $receptionist = User::factory()->receptionist()->create(['branch_id' => $firstBranch->id]);
        $ticket = $this->createTicket($client, $otherBranch);

        $this->actingAs($receptionist)
            ->get(route('receptionist.inquiries.show', $ticket))
            ->assertNotFound();
    }

    public function test_receptionist_cannot_assign_a_ticket_to_staff_from_another_branch(): void
    {
        $branch = $this->createBranch('Malé Branch');
        $otherBranch = $this->createBranch('Villingili Branch', BranchLocations::VILLINGILI);
        $client = User::factory()->create(['role' => UserRoles::CLIENT]);
        $receptionist = User::factory()->receptionist()->create(['branch_id' => $branch->id]);
        $otherBranchStaff = User::factory()->staff()->create(['branch_id' => $otherBranch->id]);
        $ticket = $this->createTicket($client, $branch);

        $this->actingAs($receptionist)
            ->post(route('receptionist.inquiries.assign', $ticket), [
                'assigned_to' => $otherBranchStaff->id,
            ])
            ->assertSessionHasErrors('assigned_to');

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'assigned_to' => null,
            'status' => SupportTicket::STATUS_OPEN,
        ]);
    }

    public function test_ticket_messages_are_escaped_in_the_conversation(): void
    {
        $branch = $this->createBranch('Malé Branch');
        $client = User::factory()->create(['role' => UserRoles::CLIENT]);
        $staff = User::factory()->staff()->create(['branch_id' => $branch->id]);
        $ticket = $this->createTicket($client, $branch);
        $ticket->update(['assigned_to' => $staff->id]);
        $message = '<script>alert("xss")</script>';

        $this->actingAs($staff)
            ->post(route('staff.support.reply', $ticket), ['message' => $message])
            ->assertRedirect(route('staff.support.show', $ticket));

        $this->actingAs($client)
            ->get(route('client.inquiries.show', $ticket))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertDontSee($message, false);
    }

    public function test_client_can_submit_an_inquiry_about_another_owners_property(): void
    {
        $branch = $this->createBranch('Malé Branch');
        $client = User::factory()->create(['role' => UserRoles::CLIENT]);
        $owner = User::factory()->propertyOwner()->create();
        $ownerProfile = Owner::create(['user_id' => $owner->id]);
        $property = Property::create([
            'owner_id' => $ownerProfile->id,
            'title' => 'Owner property',
            'description' => 'Test property',
            'address' => 'Test address',
            'location' => 'Malé',
            'monthly_rent' => 10000,
            'bedrooms' => 1,
            'bathrooms' => 1,
            'property_type' => 'apartment',
            'status' => 'available',
            'branch_id' => $branch->id,
        ]);

        $response = $this->actingAs($client)
            ->post(route('client.inquiries.store'), [
                'subject' => 'Property inquiry',
                'category' => 'Property Inquiry',
                'branch_id' => $branch->id,
                'property_id' => $property->id,
                'priority' => 'normal',
                'description' => 'I have a question about this property.',
            ]);

        $this->assertDatabaseHas('support_tickets', [
            'user_id' => $client->id,
            'property_id' => $property->id,
        ]);
        $ticket = SupportTicket::sole();
        $response->assertRedirect(route('client.inquiries.show', $ticket));
    }

    public function test_owner_cannot_submit_an_inquiry_for_another_owners_property(): void
    {
        $branch = $this->createBranch('Malé Branch');
        $owner = User::factory()->propertyOwner()->create();
        $otherOwner = User::factory()->propertyOwner()->create();
        $otherOwnerProfile = Owner::create(['user_id' => $otherOwner->id]);
        $property = Property::create([
            'owner_id' => $otherOwnerProfile->id,
            'title' => 'Private property',
            'description' => 'Test property',
            'address' => 'Test address',
            'location' => 'Malé',
            'monthly_rent' => 10000,
            'bedrooms' => 1,
            'bathrooms' => 1,
            'property_type' => 'apartment',
            'status' => 'available',
            'branch_id' => $branch->id,
        ]);

        $this->actingAs($owner)
            ->post(route('owner.inquiries.store'), [
                'subject' => 'Property inquiry',
                'category' => 'Property Inquiry',
                'branch_id' => $branch->id,
                'property_id' => $property->id,
                'priority' => 'normal',
                'description' => 'I have a question about this property.',
            ])
            ->assertSessionHasErrors('property_id');

        $this->assertDatabaseCount('support_tickets', 0);
    }

    public function test_inquiry_property_must_belong_to_the_selected_branch(): void
    {
        $branch = $this->createBranch('Malé Branch');
        $otherBranch = $this->createBranch('Villingili Branch', BranchLocations::VILLINGILI);
        $owner = User::factory()->propertyOwner()->create();
        $ownerProfile = Owner::create(['user_id' => $owner->id]);
        $property = Property::create([
            'owner_id' => $ownerProfile->id,
            'title' => 'Branch property',
            'description' => 'Test property',
            'address' => 'Test address',
            'location' => 'Villingili',
            'monthly_rent' => 10000,
            'bedrooms' => 1,
            'bathrooms' => 1,
            'property_type' => 'apartment',
            'status' => 'available',
            'branch_id' => $otherBranch->id,
        ]);

        $this->actingAs($owner)
            ->post(route('owner.inquiries.store'), [
                'subject' => 'Property inquiry',
                'category' => 'Property Inquiry',
                'branch_id' => $branch->id,
                'property_id' => $property->id,
                'priority' => 'normal',
                'description' => 'I have a question about this property.',
            ])
            ->assertSessionHasErrors('property_id');

        $this->assertDatabaseCount('support_tickets', 0);
    }

    public function test_inquiry_rejects_a_category_outside_the_available_options(): void
    {
        $branch = $this->createBranch('Malé Branch');
        $client = User::factory()->create(['role' => UserRoles::CLIENT]);

        $this->actingAs($client)
            ->post(route('client.inquiries.store'), [
                'subject' => 'Account question',
                'category' => 'Account issue',
                'branch_id' => $branch->id,
                'priority' => 'normal',
                'description' => 'I need help with my account.',
            ])
            ->assertSessionHasErrors('category');

        $this->assertDatabaseCount('support_tickets', 0);
    }

    private function createBranch(string $name, BranchLocations $location = BranchLocations::MALE): Branch
    {
        return Branch::create([
            'name' => $name,
            'location' => $location,
            'address' => 'Test address',
        ]);
    }

    private function createTicket(User $user, Branch $branch): SupportTicket
    {
        return SupportTicket::create([
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'subject' => 'Test inquiry',
            'category' => 'General Inquiry',
            'description' => 'Test description',
            'priority' => SupportTicket::PRIORITY_NORMAL,
            'status' => SupportTicket::STATUS_OPEN,
        ]);
    }
}
