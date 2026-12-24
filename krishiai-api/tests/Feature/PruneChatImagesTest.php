<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PruneChatImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_chat_images_are_deleted_and_recent_ones_are_kept(): void
    {
        Storage::fake();

        $old = ChatMessage::factory()->create([
            'image_path' => 'chat/1/old-leaf.jpg',
            'created_at' => now()->subDays(31),
        ]);
        $recent = ChatMessage::factory()->create([
            'image_path' => 'chat/1/new-leaf.jpg',
            'created_at' => now()->subDays(2),
        ]);

        Storage::disk()->put('chat/1/old-leaf.jpg', 'old-image');
        Storage::disk()->put('chat/1/new-leaf.jpg', 'new-image');

        $this->artisan('chat:prune-images')
            ->expectsOutputToContain('Pruned 1 chat image(s) and cleared 1 message(s).')
            ->assertSuccessful();

        Storage::disk()->assertMissing('chat/1/old-leaf.jpg');
        Storage::disk()->assertExists('chat/1/new-leaf.jpg');

        $this->assertNull($old->refresh()->image_path);
        $this->assertSame('chat/1/new-leaf.jpg', $recent->refresh()->image_path);
    }
}
