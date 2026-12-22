<?php

namespace Tests\Feature;

use App\Enums\UserRoles;
use App\Models\User;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    public function test_non_admin_users_cannot_access_admin_routes(): void
    {
        $client = User::factory()->make(['role' => UserRoles::CLIENT]);

        $this->actingAs($client)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($client)
            ->post(route('admin.users.store'), [
                'name' => 'Unauthorized Admin',
                'email' => 'unauthorized-admin@example.test',
                'password' => 'password123',
                'role' => UserRoles::ADMIN->value,
            ])
            ->assertForbidden();
    }
}
