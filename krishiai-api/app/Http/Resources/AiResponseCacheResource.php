<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AiResponseCacheResource extends JsonResource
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
            'normalized_question' => $this->normalized_question,
            'language' => $this->language,
            'cached_reply' => $this->cached_reply,
            'medicine_ids' => $this->medicine_ids ?? [],
            'is_organic_fallback' => $this->medicine_ids === null,
            'hit_count' => (int) $this->hit_count,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
