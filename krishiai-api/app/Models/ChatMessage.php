<?php

namespace App\Models;

use App\ChatInputType;
use App\ChatSender;
use Database\Factories\ChatMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'chat_session_id',
    'sender',
    'message_text',
    'image_path',
    'input_type',
    'recommended_medicines',
    'is_organic_fallback',
])]
class ChatMessage extends Model
{
    /** @use HasFactory<ChatMessageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sender' => ChatSender::class,
            'input_type' => ChatInputType::class,
            'recommended_medicines' => 'array',
            'is_organic_fallback' => 'boolean',
        ];
    }

    public function chatSession(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class);
    }
}
