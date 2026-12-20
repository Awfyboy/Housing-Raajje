<?php

namespace Tests\Feature\BranchManager;

use App\Enums\BranchLocations;
use App\Models\Entity\Application;
use App\Models\Entity\Branch;
use App\Models\Entity\Client;
use App\Models\Entity\Owner;
use App\Models\Entity\Property;
use App\Models\Entity\PropertyRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientOwnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_manager_sees_clients_with_branch_applications_and_owners_with_pending_branch_properties(): void
    {
        $branch = Branch::create([
            'name' => 'Malé Branch',
            'location' => BranchLocations::MALE,
            'address' => 'Malé',
        ]);
        $otherBranch = Branch::create([
            'name' => 'Hulhumalé Branch',
            'location' => BranchLocations::HULHUMALE,
            'address' => 'Hulhumalé',
        ]);
        $manager = User::factory()->branchManager()->create(['branch_id' => $branch->id]);

        $branchOwner = Owner::factory()->create();
        $branchPendingProperty = $this->createProperty($branchOwner, $branch, 'Branch Pending Property', Property::STATUS_PENDING);
        $this->createRegistration($branchPendingProperty, PropertyRegistration::STATUS_PENDING);

        $branchApplicationProperty = $this->createProperty($branchOwner, $branch, 'Branch Application Property', Property::STATUS_AVAILABLE);
        $otherBranchOwner = Owner::factory()->create();
        $otherBranchPendingProperty = $this->createProperty($otherBranchOwner, $otherBranch, 'Other Branch Pending Property', Property::STATUS_PENDING);
        $this->createRegistration($otherBranchPendingProperty, PropertyRegistration::STATUS_PENDING);
        $otherBranchApplicationProperty = $this->createProperty($otherBranchOwner, $otherBranch, 'Other Branch Application Property', Property::STATUS_AVAILABLE);

        $rejectedOwner = Owner::factory()->create();
        $rejectedProperty = $this->createProperty($rejectedOwner, $branch, 'Rejected Registration Property', Property::STATUS_PENDING);
        $this->createRegistration($rejectedProperty, PropertyRegistration::STATUS_REJECTED);

        $availableOnlyOwner = Owner::factory()->create();
        $this->createProperty($availableOnlyOwner, $branch, 'Available Only Property', Property::STATUS_AVAILABLE);

        $branchClient = Client::factory()->create();
        $this->createClientApplication($branchClient, $branchApplicationProperty);
        $otherBranchClient = Client::factory()->create();
        $this->createClientApplication($otherBranchClient, $otherBranchApplicationProperty);
        $clientWithoutApplications = Client::factory()->create();

        $this->actingAs($manager)
            ->get(route('branch-manager.clients-owners.index'))
            ->assertOk()
            ->assertSee($branchClient->user->email)
            ->assertDontSee($otherBranchClient->user->email)
            ->assertDontSee($clientWithoutApplications->user->email)
            ->assertSee($branchOwner->user->email)
            ->assertDontSee($otherBranchOwner->user->email)
            ->assertDontSee($rejectedOwner->user->email)
            ->assertDontSee($availableOnlyOwner->user->email);
    }

    private function createProperty(Owner $owner, Branch $branch, string $title, string $status): Property
    {
        return Property::create([
            'owner_id' => $owner->id,
            'branch_id' => $branch->id,
            'title' => $title,
            'description' => 'Branch manager directory test property.',
            'address' => '1 Example Road',
            'location' => 'Malé',
            'monthly_rent' => 10000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'property_type' => 'apartment',
            'status' => $status,
        ]);
    }

    private function createRegistration(Property $property, string $status): PropertyRegistration
    {
        return PropertyRegistration::create([
            'property_id' => $property->id,
            'submitted_by' => $property->owner->user_id,
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }

    private function createClientApplication(Client $client, Property $property): Application
    {
        return Application::create([
            'client_id' => $client->id,
            'property_id' => $property->id,
            'status' => Application::STATUS_PENDING,
            'submitted_at' => now(),
        ]);
    }
}
