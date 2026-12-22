<?php

namespace Tests\Feature\client;

use App\Enums\UserRoles;
use App\Models\Entity\Application;
use App\Models\Entity\Client;
use App\Models\Entity\Property;
use App\Models\User;
use App\Notifications\DatabaseNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_application_shows_success_without_a_duplicate_warning(): void
    {
        $user = User::factory()->create(['role' => UserRoles::CLIENT]);
        $client = Client::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
        ]);
        $property = Property::factory()->create([
            'status' => Property::STATUS_AVAILABLE,
        ]);

        $this->actingAs($user)
            ->from(route('client.properties.show', $property))
            ->post(route('client.applications.store', $property))
            ->assertRedirect(route('client.properties.show', $property));

        $this->assertDatabaseHas('applications', [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'status' => Application::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $property->owner->user_id,
            'type' => DatabaseNotification::class,
        ]);

        $this->get(route('client.properties.show', $property))
            ->assertOk()
            ->assertSee('Your application has been submitted!')
            ->assertDontSee("You've already applied for this property.");
    }

    public function test_client_cannot_submit_a_second_active_application_for_the_same_property(): void
    {
        $user = User::factory()->create(['role' => UserRoles::CLIENT]);
        $client = Client::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
        ]);
        $property = Property::factory()->create([
            'status' => Property::STATUS_AVAILABLE,
        ]);
        Application::create([
            'client_id' => $client->id,
            'property_id' => $property->id,
            'status' => Application::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        $this->actingAs($user)
            ->from(route('client.properties.show', $property))
            ->post(route('client.applications.store', $property))
            ->assertRedirect(route('client.properties.show', $property))
            ->assertSessionHas('error', 'You already have an active application for this property. Check your applications list to view it.');

        $this->assertDatabaseCount('applications', 1);
    }
}
