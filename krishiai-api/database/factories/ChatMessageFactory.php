<?php

namespace Database\Factories;

use App\ChatInputType;
use App\ChatSender;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatMessage>
 */
class ChatMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'chat_session_id' => ChatSession::factory(),
            'sender' => ChatSender::User,
            'message_text' => fake()->sentence(),
            'image_path' => null,
            'input_type' => ChatInputType::Text,
            'recommended_medicines' => null,
            'is_organic_fallback' => false,
        ];
    }
}
