<?php

namespace Tests\Feature;

use App\Models\Entity\Client;
use App\Models\Entity\Lease;
use App\Models\Entity\Owner;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use App\Models\Entity\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerLeaseSigningTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_sign_their_lease_and_update_pending_payment_due_dates(): void
    {
        $owner = Owner::factory()->create();
        $client = Client::factory()->create();
        $lease = $this->makeLease($owner, $client);
        $pendingPayment = Payment::create([
            'lease_id' => $lease->id,
            'amount' => 12000,
            'payment_type' => 'rent',
            'status' => Payment::STATUS_PENDING,
            'due_date' => $lease->start_date->toDateString(),
        ]);
        $paidPayment = Payment::create([
            'lease_id' => $lease->id,
            'amount' => 12000,
            'payment_type' => 'deposit',
            'status' => Payment::STATUS_PAID,
            'due_date' => $lease->start_date->toDateString(),
        ]);
        $dueDate = today()->addDays(10)->toDateString();

        $this->actingAs($owner->user)
            ->from(route('owner.leases.show', $lease))
            ->post(route('owner.leases.sign', $lease), ['payment_due_date' => $dueDate])
            ->assertRedirect(route('owner.leases.show', $lease))
            ->assertSessionHas('success', 'Lease signed successfully. Awaiting client signature and staff final approval.');

        $this->assertNotNull($lease->fresh()->owner_signed_at);
        $this->assertDatabaseHas('payments', [
            'id' => $pendingPayment->id,
            'due_date' => $dueDate,
        ]);
        $this->assertDatabaseHas('payments', [
            'id' => $paidPayment->id,
            'due_date' => $lease->start_date->toDateString(),
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $owner->user_id,
            'action' => 'SIGN_LEASE_OWNER',
            'entity_type' => 'Lease',
            'entity_id' => $lease->id,
        ]);
    }

    public function test_owner_cannot_sign_a_lease_owned_by_another_owner(): void
    {
        $owner = Owner::factory()->create();
        $otherOwner = Owner::factory()->create();
        $client = Client::factory()->create();
        $lease = $this->makeLease($otherOwner, $client);

        $this->actingAs($owner->user)
            ->post(route('owner.leases.sign', $lease), ['payment_due_date' => today()->toDateString()])
            ->assertForbidden();

        $this->assertNull($lease->fresh()->owner_signed_at);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_already_signed_and_closed_leases_cannot_be_signed_again(): void
    {
        $owner = Owner::factory()->create();
        $client = Client::factory()->create();
        $signedLease = $this->makeLease($owner, $client, Lease::STATUS_PENDING_SIGNATURE, [
            'owner_signed_at' => now()->subDay(),
        ]);
        $closedLease = $this->makeLease($owner, $client, Lease::STATUS_ACTIVE);

        $this->actingAs($owner->user)
            ->from(route('owner.leases.show', $signedLease))
            ->post(route('owner.leases.sign', $signedLease))
            ->assertRedirect(route('owner.leases.show', $signedLease))
            ->assertSessionHas('error', 'You have already signed this lease.');

        $this->from(route('owner.leases.show', $closedLease))
            ->post(route('owner.leases.sign', $closedLease))
            ->assertRedirect(route('owner.leases.show', $closedLease))
            ->assertSessionHas('error', 'This lease is not open for signing.');

        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeLease(
        Owner $owner,
        Client $client,
        string $status = Lease::STATUS_PENDING_SIGNATURE,
        array $attributes = []
    ): Lease {
        $staffUser = User::factory()->staff()->create();
        $staff = Staff::create([
            'user_id' => $staffUser->id,
            'employee_number' => 'LEASE-STAFF-'.$staffUser->id,
            'employment_status' => Staff::STATUS_ACTIVE,
        ]);
        $property = Property::create([
            'owner_id' => $owner->id,
            'branch_id' => null,
            'title' => 'Lease Signing Property '.$staffUser->id,
            'description' => 'A lease signing test property.',
            'address' => '1 Example Road',
            'location' => 'Male',
            'monthly_rent' => 12000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'property_type' => 'apartment',
            'status' => Property::STATUS_RENTED,
        ]);

        return Lease::create(array_merge([
            'lease_number' => 'SIGN-LEASE-'.$staffUser->id,
            'property_id' => $property->id,
            'owner_id' => $owner->id,
            'client_id' => $client->id,
            'staff_id' => $staff->id,
            'start_date' => today(),
            'end_date' => today()->addYear(),
            'monthly_rent' => 12000,
            'security_deposit' => 12000,
            'status' => $status,
        ], $attributes));
    }
}
