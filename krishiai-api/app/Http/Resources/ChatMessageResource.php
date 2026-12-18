<?php

namespace App\Http\Resources;

use App\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatMessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chat_session_id' => $this->chat_session_id,
            'sender' => $this->sender,
            'message_text' => $this->message_text,
            'image_url' => Media::url($this->image_path),
            'input_type' => $this->input_type,
            'recommended_medicines' => $this->recommended_medicines ?? [],
            'is_organic_fallback' => (bool) $this->is_organic_fallback,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
