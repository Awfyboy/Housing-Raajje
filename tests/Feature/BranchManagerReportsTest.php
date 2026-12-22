<?php

namespace Tests\Feature;

use App\Models\Entity\Application;
use App\Models\Entity\Branch;
use App\Models\Entity\Client;
use App\Models\Entity\Lease;
use App\Models\Entity\MaintenanceRequest;
use App\Models\Entity\Owner;
use App\Models\Entity\Payment;
use App\Models\Entity\Property;
use App\Models\Entity\Staff;
use App\Models\Entity\Viewing;
use App\Models\Entity\ViewingFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class BranchManagerReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_reports_and_operations_pages_use_real_branch_data_only(): void
    {
        $branch = Branch::create([
            'name' => 'Male Branch',
            'location' => 'male',
            'address' => 'Male',
        ]);
        $otherBranch = Branch::create([
            'name' => 'Other Branch',
            'location' => 'hulhumale',
            'address' => 'Hulhumale',
        ]);
        $manager = User::factory()->branchManager()->create(['branch_id' => $branch->id]);
        $owner = Owner::factory()->create();
        $otherOwner = Owner::factory()->create();
        $client = Client::factory()->create();
        $otherClient = Client::factory()->create();
        $property = $this->createProperty($owner, $branch, 'Branch Report Property', Property::STATUS_RENTED);
        $this->createProperty($owner, $branch, 'Stale Rented Status Property', Property::STATUS_RENTED);
        $otherProperty = $this->createProperty($otherOwner, $otherBranch, 'Other Branch Private Property', Property::STATUS_RENTED);
        $application = $this->makeApplication($client, $property);
        $otherApplication = $this->makeApplication($otherClient, $otherProperty);

        $staffUser = User::factory()->staff()->create(['branch_id' => $branch->id]);
        $staff = Staff::create([
            'user_id' => $staffUser->id,
            'employee_number' => 'REPORT-STAFF-001',
            'employment_status' => Staff::STATUS_ACTIVE,
        ]);
        $otherStaffUser = User::factory()->staff()->create(['branch_id' => $otherBranch->id]);
        $otherStaff = Staff::create([
            'user_id' => $otherStaffUser->id,
            'employee_number' => 'REPORT-STAFF-002',
            'employment_status' => Staff::STATUS_ACTIVE,
        ]);

        $lease = $this->createLease($property, $owner, $client, $staff, 'BR-MALE-001');
        $otherLease = $this->createLease($otherProperty, $otherOwner, $otherClient, $otherStaff, 'BR-OTHER-001');
        $payment = Payment::create([
            'lease_id' => $lease->id,
            'amount' => 12000,
            'payment_type' => 'rent',
            'status' => Payment::STATUS_PAID,
            'due_date' => today(),
            'paid_at' => now(),
            'transaction_reference' => 'REPORT-PAYMENT-001',
        ]);
        Payment::create([
            'lease_id' => $lease->id,
            'amount' => 2500,
            'payment_type' => 'deposit',
            'status' => Payment::STATUS_PAID,
            'due_date' => today(),
            'paid_at' => now(),
            'transaction_reference' => 'REPORT-DEPOSIT-001',
        ]);
        Payment::create([
            'lease_id' => $lease->id,
            'amount' => 2500,
            'payment_type' => 'advance',
            'status' => Payment::STATUS_PENDING,
            'due_date' => today(),
        ]);
        Payment::create([
            'lease_id' => $otherLease->id,
            'amount' => 99000,
            'payment_type' => 'rent',
            'status' => Payment::STATUS_PAID,
            'due_date' => today(),
            'paid_at' => now(),
            'transaction_reference' => 'REPORT-PAYMENT-002',
        ]);

        $viewing = Viewing::create([
            'application_id' => $application->id,
            'scheduled_by' => $client->user_id,
            'staff_id' => $staff->id,
            'scheduled_at' => now()->subDay(),
            'completed_at' => now()->subDay(),
            'status' => Viewing::STATUS_COMPLETED,
        ]);
        ViewingFeedback::create([
            'viewing_id' => $viewing->id,
            'rating' => 3,
            'interested' => false,
            'reason_category' => 'too_expensive',
            'comments' => 'Client feedback for the branch report.',
        ]);
        Viewing::create([
            'application_id' => $otherApplication->id,
            'scheduled_by' => $otherClient->user_id,
            'staff_id' => $otherStaff->id,
            'scheduled_at' => now()->subDay(),
            'completed_at' => now()->subDay(),
            'status' => Viewing::STATUS_COMPLETED,
        ]);

        MaintenanceRequest::create([
            'property_id' => $property->id,
            'reported_by' => $manager->id,
            'title' => 'Branch water leak',
            'description' => 'A pipe requires urgent repair.',
            'priority' => MaintenanceRequest::PRIORITY_URGENT,
            'status' => MaintenanceRequest::STATUS_OPEN,
            'reported_at' => now(),
        ]);
        MaintenanceRequest::create([
            'property_id' => $otherProperty->id,
            'reported_by' => $otherStaffUser->id,
            'title' => 'Private branch repair',
            'description' => 'This request belongs to another branch.',
            'priority' => MaintenanceRequest::PRIORITY_HIGH,
            'status' => MaintenanceRequest::STATUS_OPEN,
            'reported_at' => now(),
        ]);

        $reportResponse = $this->actingAs($manager)
            ->get(route('branch-manager.operations.reports'))
            ->assertOk()
            ->assertSee($property->title)
            ->assertDontSee($otherProperty->title)
            ->assertSee('MVR 12,000.00')
            ->assertDontSee('MVR 99,000.00')
            ->assertSee('Unavailable properties')
            ->assertSee('Leases created this month')
            ->assertSee('Properties with active leases')
            ->assertSee('Average submission-to-decision time')
            ->assertSee('Staff Viewing Performance')
            ->assertSee($staffUser->name)
            ->assertSee('Price: a little expensive')
            ->assertSee('Branch water leak')
            ->assertDontSee('Private branch repair');
        $reportResponse->assertViewHas('report', fn (array $report): bool => $report['properties']['rented'] === 1
            && $report['properties']['occupancy_rate'] === 50
            && $report['payments']['collected'] === 14500.0
            && $report['payments']['rent_collected'] === 12000.0
            && $report['payments']['collected_rent_ytd'] === 12000.0
            && $report['payments']['due_this_month'] === 17000.0
            && $report['payments']['paid_due_this_month'] === 14500.0
            && $report['payments']['due_collection_rate'] === 85.0);
        $reportResponse->assertViewHas('monthlyCollections', function (Collection $monthlyCollections): bool {
            $currentMonth = $monthlyCollections->firstWhere('label', now()->format('M Y'));

            return $currentMonth !== null && $currentMonth['amount'] === 12000.0;
        });
        $reportResponse->assertViewHas('paymentTypeTotals', fn (Collection $totals): bool => $totals->get('rent') === 12000.0
            && $totals->get('deposit') === 2500.0);

        $this->get(route('branch-manager.operations.viewings'))
            ->assertOk()
            ->assertSee($property->title)
            ->assertDontSee($otherProperty->title);

        $this->get(route('branch-manager.operations.leases'))
            ->assertOk()
            ->assertSee($lease->lease_number)
            ->assertDontSee($otherLease->lease_number);

        $this->get(route('branch-manager.operations.payments'))
            ->assertOk()
            ->assertSee($payment->transaction_reference)
            ->assertDontSee('REPORT-PAYMENT-002');

        $this->get(route('branch-manager.operations.maintenance'))
            ->assertOk()
            ->assertSee('Branch water leak')
            ->assertDontSee('Private branch repair');

        $dashboard = $this->get(route('branch-manager.dashboard'))
            ->assertOk()
            ->assertSee('Payments &amp; Finance', false)
            ->assertSee('Completed Viewings');
        $dashboard->assertViewHas('totalClients', 1);
        $dashboard->assertViewHas('totalOwners', 1);
        $dashboard->assertViewHas('totalProperties', 2);
        $dashboard->assertViewHas('pendingRegistrations', 0);
        $dashboard->assertViewHas('activeLeases', 1);
        $dashboard->assertViewHas('openMaintenance', 1);
        $dashboard->assertViewHas('urgentMaintenance', 1);
        $dashboard->assertViewHas('openSupportTickets', 0);

        $this->actingAs($owner->user)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('MVR 12,000')
            ->assertSee('1 rent payment collected this month')
            ->assertSee($property->title)
            ->assertDontSee($otherProperty->title);
    }

    public function test_due_collection_rate_is_omitted_when_no_payments_are_due_yet(): void
    {
        $branch = Branch::create([
            'name' => 'Male Branch',
            'location' => 'male',
            'address' => 'Male',
        ]);
        $manager = User::factory()->branchManager()->create(['branch_id' => $branch->id]);

        $response = $this->actingAs($manager)
            ->get(route('branch-manager.operations.reports'))
            ->assertOk()
            ->assertSee('No payments were due so far this month.');

        $response->assertViewHas('report', fn (array $report): bool => $report['payments']['due_this_month'] === 0.0
            && $report['payments']['due_collection_rate'] === null);
    }

    private function createProperty(Owner $owner, Branch $branch, string $title, string $status): Property
    {
        return Property::create([
            'owner_id' => $owner->id,
            'branch_id' => $branch->id,
            'title' => $title,
            'description' => 'A branch dashboard test property.',
            'address' => '1 Example Road',
            'location' => 'Male',
            'monthly_rent' => 12000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'property_type' => 'apartment',
            'status' => $status,
        ]);
    }

    private function makeApplication(Client $client, Property $property): Application
    {
        return Application::create([
            'client_id' => $client->id,
            'property_id' => $property->id,
            'status' => Application::STATUS_APPROVED,
            'submitted_at' => now(),
            'reviewed_at' => now(),
        ]);
    }

    private function createLease(Property $property, Owner $owner, Client $client, Staff $staff, string $number): Lease
    {
        return Lease::create([
            'lease_number' => $number,
            'property_id' => $property->id,
            'owner_id' => $owner->id,
            'client_id' => $client->id,
            'staff_id' => $staff->id,
            'start_date' => today()->subMonth(),
            'end_date' => today()->addMonth(),
            'monthly_rent' => 12000,
            'security_deposit' => 12000,
            'status' => Lease::STATUS_ACTIVE,
        ]);
    }
}
