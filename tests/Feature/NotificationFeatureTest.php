<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\DatabaseNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_receive_and_mark_database_notification_as_read(): void
    {
        $user = User::factory()->client()->create();

        Notification::send($user, new DatabaseNotification(
            'Test notification',
            'This is a test message.',
            '/client/dashboard',
            'test'
        ));

        $databaseNotification = $user->notifications()->first();

        $this->assertNotNull($databaseNotification);
        $this->assertSame('Test notification', $databaseNotification->data['title']);
        $this->assertNull($databaseNotification->read_at);

        $response = $this->actingAs($user)
            ->post(route('notifications.read', $databaseNotification->id));

        $response->assertRedirect('/client/dashboard');
        $this->assertNotNull($databaseNotification->fresh()->read_at);
    }

    public function test_notifications_are_scoped_to_the_authenticated_user(): void
    {
        $owner = User::factory()->propertyOwner()->create();
        $otherUser = User::factory()->client()->create();

        Notification::send($owner, new DatabaseNotification(
            'Owner notice',
            'Private owner notification.',
            '/owner/dashboard',
            'owner_notice'
        ));

        $notification = $owner->notifications()->first();

        $this->actingAs($otherUser)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();
    }
}
