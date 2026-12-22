<?php

namespace Tests\Feature;

use App\Models\Entity\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternalDashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_dashboard_loads_branch_scoped_operational_summaries(): void
    {
        $branch = $this->createBranch();
        $staff = User::factory()->staff()->create(['branch_id' => $branch->id]);

        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertViewHas('availableProperties', 0)
            ->assertViewHas('openMaintenance', 0)
            ->assertViewHas('paymentsAwaitingVerification', 0)
            ->assertViewHas('pendingRegistrations', 0)
            ->assertViewHas('mySupportTickets', 0);
    }

    public function test_receptionist_dashboard_loads_branch_scoped_operational_summaries(): void
    {
        $branch = $this->createBranch();
        $receptionist = User::factory()->receptionist()->create(['branch_id' => $branch->id]);

        $this->actingAs($receptionist)
            ->get(route('receptionist.dashboard'))
            ->assertOk()
            ->assertViewHas('appointments', 0)
            ->assertViewHas('totalViewings', 0)
            ->assertViewHas('newInquiries', 0)
            ->assertViewHas('totalProperties', 0);
    }

    private function createBranch(): Branch
    {
        return Branch::create([
            'name' => 'Internal Dashboard Branch',
            'location' => 'male',
            'address' => 'Male',
        ]);
    }
}
