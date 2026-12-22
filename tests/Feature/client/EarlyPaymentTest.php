<?php

namespace Tests\Feature\client;

use App\Models\Entity\Client;
use App\Models\Entity\Lease;
use App\Models\Entity\Owner;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use App\Models\Entity\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EarlyPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_submit_a_future_rent_payment_early(): void
    {
        $client = Client::factory()->create();
        $owner = Owner::factory()->create();
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $staffUser = User::factory()->staff()->create();
        $staff = Staff::create([
            'user_id' => $staffUser->id,
            'employee_number' => 'EARLY-PAYMENT-STAFF',
        ]);
        $lease = Lease::create([
            'lease_number' => 'EARLY-PAYMENT-LEASE',
            'property_id' => $property->id,
            'owner_id' => $owner->id,
            'client_id' => $client->id,
            'staff_id' => $staff->id,
            'start_date' => today(),
            'end_date' => today()->addYear(),
            'monthly_rent' => 12000,
            'security_deposit' => 12000,
            'status' => Lease::STATUS_ACTIVE,
        ]);
        $payment = Payment::create([
            'lease_id' => $lease->id,
            'amount' => 12000,
            'payment_type' => 'rent',
            'status' => Payment::STATUS_PENDING,
            'due_date' => today()->addMonth(),
        ]);

        $this->actingAs($client->user)
            ->post(route('client.payments.submit', $payment), [
                'transaction_reference' => 'EARLY-RENT-PAYMENT-001',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Payment reference submitted. Staff will verify and confirm your payment.');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'transaction_reference' => 'EARLY-RENT-PAYMENT-001',
        ]);
    }
}
