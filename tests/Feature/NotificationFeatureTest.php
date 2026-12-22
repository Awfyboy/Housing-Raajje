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
            'test'
        ));

        $databaseNotification = $user->notifications()->first();

        $this->assertNotNull($databaseNotification);
        $this->assertSame('Test notification', $databaseNotification->data['title']);
        $this->assertNull($databaseNotification->read_at);

        $response = $this->actingAs($user)
            ->from(route('notifications.index'))
            ->post(route('notifications.read', $databaseNotification->id));

        $response->assertRedirect(route('notifications.index'));
        $this->assertNotNull($databaseNotification->fresh()->read_at);
    }

    public function test_notifications_are_scoped_to_the_authenticated_user(): void
    {
        $owner = User::factory()->propertyOwner()->create();
        $otherUser = User::factory()->client()->create();

        Notification::send($owner, new DatabaseNotification(
            'Owner notice',
            'Private owner notification.',
            'owner_notice'
        ));

        $notification = $owner->notifications()->first();

        $this->actingAs($otherUser)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();
    }

    public function test_notification_page_separates_read_notifications_and_flyout_only_shows_unread(): void
    {
        $staff = User::factory()->staff()->create();

        Notification::send($staff, new DatabaseNotification(
            'Older notice',
            'This notice has already been read.',
            'older_notice'
        ));
        $staff->notifications()->firstOrFail()->markAsRead();

        Notification::send($staff, new DatabaseNotification(
            'New notice',
            'This notice is unread.',
            'new_notice'
        ));

        $response = $this->actingAs($staff)->get(route('notifications.index'));

        $response->assertOk()
            ->assertSee('New notifications')
            ->assertSee('Older notifications')
            ->assertSee('Older notice')
            ->assertSee('New notice')
            ->assertSee('notification-flyout-panel');

        $html = $response->getContent();
        $flyoutStart = strpos($html, '<details class="notification-flyout">');
        $flyoutEnd = strpos($html, '</details>', $flyoutStart);
        $flyoutHtml = substr($html, $flyoutStart, $flyoutEnd - $flyoutStart);

        $this->assertStringContainsString('New notice', $flyoutHtml);
        $this->assertStringNotContainsString('Older notice', $flyoutHtml);
    }
}
