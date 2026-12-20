<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRoles;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_users_cannot_download_database_backups(): void
    {
        $client = User::factory()->create(['role' => UserRoles::CLIENT]);

        $this->actingAs($client)
            ->post(route('admin.database-backup.download'))
            ->assertForbidden();
    }
}
