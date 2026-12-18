<?php

namespace Tests\Feature;

use App\Models\MarketplaceListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ListingMessageApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_use_listing_chat(): void
    {
        $listing = MarketplaceListing::factory()->create();

        $this->getJson('/api/conversations')->assertUnauthorized();
        $this->postJson("/api/listings/{$listing->id}/conversation")->assertUnauthorized();
        $this->postJson('/api/conversations/1/messages', ['body' => 'Hello'])->assertUnauthorized();

        $this->assertDatabaseCount('listing_conversations', 0);
    }

    public function test_buyer_can_start_a_conversation_and_reopen_it(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = MarketplaceListing::factory()->create(['user_id' => $seller->id]);

        Sanctum::actingAs($buyer);

        $first = $this->postJson("/api/listings/{$listing->id}/conversation")
            ->assertCreated()
            ->assertJsonPath('data.listing.id', $listing->id)
            ->assertJsonPath('data.buyer.id', $buyer->id)
            ->assertJsonPath('data.seller.id', $seller->id)
            ->assertJsonPath('data.other_party.id', $seller->id)
            ->assertJsonPath('data.messages', []);

        $conversationId = $first->json('data.id');

        $this->postJson("/api/listings/{$listing->id}/conversation")
            ->assertOk()
            ->assertJsonPath('data.id', $conversationId);

        $this->assertDatabaseCount('listing_conversations', 1);
    }

    public function test_seller_cannot_start_a_conversation_on_their_own_listing(): void
    {
        $seller = User::factory()->create();
        $listing = MarketplaceListing::factory()->create(['user_id' => $seller->id]);

        Sanctum::actingAs($seller);

        $this->postJson("/api/listings/{$listing->id}/conversation")
            ->assertUnprocessable();

        $this->assertDatabaseCount('listing_conversations', 0);
    }

    public function test_both_parties_can_send_messages_and_messages_are_validated(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = MarketplaceListing::factory()->create(['user_id' => $seller->id]);

        Sanctum::actingAs($buyer);

        $conversationId = $this->postJson("/api/listings/{$listing->id}/conversation")
            ->assertCreated()
            ->json('data.id');

        $this->postJson("/api/conversations/{$conversationId}/messages", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'body' => str_repeat('a', 1001),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'body' => 'How many ducks are left?',
            'input_type' => 'voice',
        ])
            ->assertCreated()
            ->assertJsonPath('data.body', 'How many ducks are left?')
            ->assertJsonPath('data.input_type', 'voice')
            ->assertJsonPath('data.is_mine', true);

        Sanctum::actingAs($seller);

        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'body' => 'Around twenty are still available.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_mine', true);

        $this->assertDatabaseCount('listing_messages', 2);
    }

    public function test_conversation_list_shows_unread_counts_and_opening_marks_messages_read(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $outsider = User::factory()->create();
        $listing = MarketplaceListing::factory()->create([
            'user_id' => $seller->id,
            'title_en' => 'Deshi ducks',
        ]);

        Sanctum::actingAs($buyer);
        $conversationId = $this->postJson("/api/listings/{$listing->id}/conversation")
            ->json('data.id');
        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'body' => 'Is the price negotiable?',
        ])->assertCreated();

        Sanctum::actingAs($seller);

        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.id', $conversationId)
            ->assertJsonPath('data.0.other_party.id', $buyer->id)
            ->assertJsonPath('data.0.unread_count', 1)
            ->assertJsonPath('data.0.last_message.body', 'Is the price negotiable?');

        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'body' => 'Yes, a little.',
        ])->assertCreated();

        Sanctum::actingAs($buyer);

        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.unread_count', 1);

        $opened = $this->getJson("/api/conversations/{$conversationId}")
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0)
            ->assertJsonCount(2, 'data.messages')
            ->assertJsonPath('data.messages.0.body', 'Is the price negotiable?')
            ->assertJsonPath('data.messages.0.is_mine', true)
            ->assertJsonPath('data.messages.1.body', 'Yes, a little.')
            ->assertJsonPath('data.messages.1.is_mine', false);

        $this->assertNotNull($opened->json('data.messages.1.read_at'));

        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.unread_count', 0);

        Sanctum::actingAs($outsider);

        $this->getJson('/api/conversations')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/conversations/{$conversationId}")->assertForbidden();
        $this->postJson("/api/conversations/{$conversationId}/messages", [
            'body' => 'Let me in.',
        ])->assertForbidden();
    }
}
