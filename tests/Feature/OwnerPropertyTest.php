<?php

namespace Tests\Feature;

use App\Enums\BranchLocations;
use App\Models\Entity\Branch;
use App\Models\Entity\Owner;
use App\Models\Entity\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerPropertyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_filter_unavailable_properties(): void
    {
        $owner = Owner::factory()->create();
        $availableProperty = Property::factory()->create([
            'owner_id' => $owner->id,
            'status' => Property::STATUS_AVAILABLE,
        ]);
        $unavailableProperty = Property::factory()->create([
            'owner_id' => $owner->id,
            'status' => Property::STATUS_UNAVAILABLE,
        ]);

        $this->actingAs($owner->user)
            ->get(route('owner.properties.index', ['status' => Property::STATUS_UNAVAILABLE]))
            ->assertOk()
            ->assertSee($unavailableProperty->title)
            ->assertDontSee($availableProperty->title)
            ->assertSee('Unavailable / Maintenance');
    }

    public function test_owner_property_location_assigns_the_correct_branch_and_staff_can_review_it(): void
    {
        $maleBranch = Branch::create([
            'name' => 'Malé Branch',
            'location' => BranchLocations::MALE,
            'address' => 'Malé',
        ]);
        $hulhumaleBranch = Branch::create([
            'name' => 'Hulhumalé Branch',
            'location' => BranchLocations::HULHUMALE,
            'address' => 'Hulhumalé',
        ]);
        $owner = Owner::factory()->create();
        $propertyData = [
            'title' => 'Hulhumalé Test Home',
            'description' => 'A property submitted in Hulhumalé.',
            'property_type' => 'apartment',
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => 'Lot 1, Hulhumalé',
            'location' => BranchLocations::HULHUMALE->value,
            'monthly_rent' => 12000,
        ];

        $this->actingAs($owner->user)
            ->get(route('owner.properties.create'))
            ->assertOk()
            ->assertSee('<select name="location"', false)
            ->assertSee('value="hulhumale"', false)
            ->assertSee('Hulhumalé');

        $this->post(route('owner.properties.store'), $propertyData)
            ->assertRedirect(route('owner.properties.index'));

        $property = Property::query()->where('title', 'Hulhumalé Test Home')->firstOrFail();

        $this->assertSame($hulhumaleBranch->id, $property->branch_id);
        $this->assertNotSame($maleBranch->id, $property->branch_id);
        $this->assertSame('Hulhumalé', $property->location);

        $this->get(route('owner.properties.edit', $property))
            ->assertOk()
            ->assertSee('<select name="location"', false)
            ->assertSee('value="hulhumale" selected', false);

        $this->put(route('owner.properties.update', $property), $propertyData)
            ->assertRedirect(route('owner.properties.index'));

        $property->refresh();
        $this->assertSame($hulhumaleBranch->id, $property->branch_id);
        $this->assertSame('Hulhumalé', $property->location);

        $staff = User::factory()->staff()->create([
            'branch_id' => $hulhumaleBranch->id,
        ]);

        $this->actingAs($staff)
            ->get(route('staff.properties.registrations'))
            ->assertOk()
            ->assertSee($property->title)
            ->assertSee(route('staff.properties.show', [
                'property' => $property,
                'from' => 'registrations',
            ]), false);

        $registrationReviewUrl = route('staff.properties.show', [
            'property' => $property,
            'from' => 'registrations',
        ]);

        $this->get($registrationReviewUrl)
            ->assertOk()
            ->assertSee('Back to Registrations')
            ->assertSee('href="'.e(route('staff.properties.registrations')).'"', false);

        $this->from($registrationReviewUrl)
            ->post(route('staff.properties.approve', $property))
            ->assertRedirect($registrationReviewUrl);

        $this->get(route('staff.properties.index'))
            ->assertOk()
            ->assertSee($property->title);
    }
}
