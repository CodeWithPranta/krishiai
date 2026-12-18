<?php

namespace Tests\Feature;

use App\Models\MarketplaceListing;
use App\Models\PushSubscription;
use App\Models\User;
use App\PreferredLanguage;
use App\Services\WebPushNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A realistic browser subscription payload.
     *
     * @return array{endpoint: string, keys: array{p256dh: string, auth: string}}
     */
    private function subscription(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123'): array
    {
        return [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
                'auth' => 'tBHItJI5svbpez7KI4CCXg',
            ],
        ];
    }

    public function test_the_public_vapid_key_is_exposed(): void
    {
        config(['webpush.public_key' => 'test-public-key']);

        $this->getJson('/api/push/public-key')
            ->assertOk()
            ->assertJsonPath('data.public_key', 'test-public-key');
    }

    public function test_guests_cannot_manage_push_subscriptions(): void
    {
        $this->postJson('/api/push/subscriptions', $this->subscription())
            ->assertUnauthorized();

        $this->deleteJson('/api/push/subscriptions', [
            'endpoint' => $this->subscription()['endpoint'],
        ])->assertUnauthorized();
    }

    public function test_users_can_store_refresh_and_remove_push_subscriptions(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/push/subscriptions', $this->subscription())
            ->assertCreated();

        $this->assertDatabaseCount('push_subscriptions', 1);

        $this->postJson('/api/push/subscriptions', [
            ...$this->subscription(),
            'keys' => ['p256dh' => 'new-p256dh', 'auth' => 'new-auth'],
        ])->assertCreated();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'p256dh' => 'new-p256dh',
            'auth' => 'new-auth',
        ]);

        $this->deleteJson('/api/push/subscriptions', [
            'endpoint' => $this->subscription()['endpoint'],
        ])->assertNoContent();

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_a_new_device_subscription_moves_to_the_active_user(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        PushSubscription::query()->create([
            'user_id' => $first->id,
            'endpoint' => $this->subscription()['endpoint'],
            'p256dh' => 'old',
            'auth' => 'old',
        ]);

        Sanctum::actingAs($second);

        $this->postJson('/api/push/subscriptions', $this->subscription())
            ->assertCreated();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => $this->subscription()['endpoint'],
            'user_id' => $second->id,
        ]);
    }

    public function test_admin_moderation_decisions_push_a_notification_to_the_seller(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->create([
            'preferred_language' => PreferredLanguage::En,
        ]);
        $approved = MarketplaceListing::factory()->pending()->create([
            'user_id' => $seller->id,
            'title_en' => 'Approved ducks',
        ]);
        $rejected = MarketplaceListing::factory()->pending()->create([
            'user_id' => $seller->id,
            'title_en' => 'Rejected ducks',
        ]);

        $payloads = [];

        $this->mock(WebPushNotifier::class, function ($mock) use (&$payloads, $seller): void {
            $mock->shouldReceive('sendToUser')
                ->twice()
                ->withArgs(function (User $user, array $payload) use (&$payloads, $seller): bool {
                    if ($user->id !== $seller->id) {
                        return false;
                    }

                    $payloads[] = $payload;

                    return true;
                });
        });

        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/listings/{$approved->id}/moderation", [
            'moderation_status' => 'approved',
        ])->assertOk();

        $this->patchJson("/api/admin/listings/{$rejected->id}/moderation", [
            'moderation_status' => 'rejected',
        ])->assertOk();

        // Re-saving the same decision must not notify the seller again.
        $this->patchJson("/api/admin/listings/{$approved->id}/moderation", [
            'moderation_status' => 'approved',
        ])->assertOk();

        $this->assertStringContainsString('approved', $payloads[0]['title']);
        $this->assertStringContainsString('Approved ducks', $payloads[0]['body']);
        $this->assertSame('/my-listings', $payloads[0]['url']);

        $this->assertStringContainsString('Rejected ducks', $payloads[1]['body']);
    }

    public function test_a_new_listing_message_pushes_a_notification_to_the_other_participant(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = MarketplaceListing::factory()->create(['user_id' => $seller->id]);

        Sanctum::actingAs($buyer);

        $conversationId = $this->postJson("/api/listings/{$listing->id}/conversation")
            ->assertCreated()
            ->json('data.id');

        Sanctum::actingAs($seller);

        $sent = null;

        $this->mock(WebPushNotifier::class, function ($mock) use ($buyer, &$sent): void {
            $mock->shouldReceive('sendToUser')
                ->once()
                ->withArgs(function (User $user, array $payload) use ($buyer, &$sent): bool {
                    $sent = ['user' => $user->id, 'payload' => $payload];

                    return $user->id === $buyer->id;
                });
        });

        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'body' => 'Around twenty ducks are still available.',
        ])->assertCreated();

        $this->assertSame($buyer->id, $sent['user']);
        $this->assertSame($seller->name, $sent['payload']['title']);
        $this->assertStringContainsString('twenty ducks', $sent['payload']['body']);
        $this->assertSame('/messages', $sent['payload']['url']);
    }
}
