<?php

namespace Tests\Feature;

use App\Models\Tender;
use App\Models\User;
use App\Notifications\SubscriptionActivated;
use App\Notifications\TenderCancelled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(User $user): array
    {
        // Several users act within one test; drop the user cached from the previous request.
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    private function seedNotifications(User $user): void
    {
        $tender = Tender::factory()->cancelled()->create(['cancellation_reason' => 'سبب']);

        $user->notify(new TenderCancelled($tender));
        $user->notify(new SubscriptionActivated(now()->addMonth()));
    }

    public function test_user_lists_own_notifications_with_the_shared_shape(): void
    {
        $user = User::factory()->create();
        $this->seedNotifications($user);
        $this->seedNotifications(User::factory()->create());

        $this->getJson('/api/notifications', $this->authHeaders($user))
            ->assertOk()
            ->assertJsonCount(2, 'data.notifications')
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.meta.unread_count', 2)
            ->assertJsonStructure(['data' => ['notifications' => [[
                'id', 'category', 'type', 'title', 'body', 'action_url', 'is_read', 'read_at', 'created_at',
            ]]]])
            ->assertJsonPath('data.notifications.0.is_read', false);
    }

    public function test_category_filter(): void
    {
        $user = User::factory()->create();
        $this->seedNotifications($user);

        $this->getJson('/api/notifications?category=financial', $this->authHeaders($user))
            ->assertOk()
            ->assertJsonCount(1, 'data.notifications')
            ->assertJsonPath('data.notifications.0.type', 'subscription.activated')
            ->assertJsonPath('data.notifications.0.category', 'financial')
            ->assertJsonPath('data.meta.unread_count', 2);

        $this->getJson('/api/notifications?category=requests', $this->authHeaders($user))
            ->assertOk()
            ->assertJsonCount(0, 'data.notifications');
    }

    public function test_unknown_category_is_rejected(): void
    {
        $this->getJson('/api/notifications?category=spam', $this->authHeaders(User::factory()->create()))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category');
    }

    public function test_unread_count(): void
    {
        $user = User::factory()->create();
        $this->seedNotifications($user);
        $user->notifications()->first()->markAsRead();

        $this->getJson('/api/notifications/unread-count', $this->authHeaders($user))
            ->assertOk()
            ->assertJsonPath('data.unread_count', 1);
    }

    public function test_mark_one_as_read(): void
    {
        $user = User::factory()->create();
        $this->seedNotifications($user);
        $id = $user->notifications()->first()->id;

        $this->postJson("/api/notifications/{$id}/read", [], $this->authHeaders($user))
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.is_read', true);

        $this->assertSame(1, $user->unreadNotifications()->count());
    }

    public function test_cannot_read_someone_elses_notification(): void
    {
        $owner = User::factory()->create();
        $this->seedNotifications($owner);
        $id = $owner->notifications()->first()->id;

        $this->postJson("/api/notifications/{$id}/read", [], $this->authHeaders(User::factory()->create()))
            ->assertNotFound();

        $this->assertNull($owner->notifications()->find($id)->read_at);
    }

    public function test_mark_all_as_read_only_touches_own_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->seedNotifications($user);
        $this->seedNotifications($other);

        $this->postJson('/api/notifications/read-all', [], $this->authHeaders($user))
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(2, $other->unreadNotifications()->count());
    }

    public function test_guest_is_rejected(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
        $this->getJson('/api/notifications/unread-count')->assertUnauthorized();
        $this->postJson('/api/notifications/read-all')->assertUnauthorized();
    }
}
