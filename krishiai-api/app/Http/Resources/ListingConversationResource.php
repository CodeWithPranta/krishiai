<?php

namespace App\Http\Resources;

use App\Media;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingConversationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isSeller = $user !== null && $user->id === $this->seller_id;
        $otherParty = $this->relationLoaded('buyer') && $this->relationLoaded('seller')
            ? ($isSeller ? $this->buyer : $this->seller)
            : null;

        return [
            'id' => $this->id,
            'listing' => $this->whenLoaded('listing', fn (): array => [
                'id' => $this->listing->id,
                'slug' => $this->listing->slug,
                'title_bn' => $this->listing->title_bn,
                'title_en' => $this->listing->title_en,
                'image' => Media::url(($this->listing->images ?? [])[0] ?? null),
            ]),
            'buyer' => $this->whenLoaded('buyer', fn (): array => $this->partyPayload($this->buyer)),
            'seller' => $this->whenLoaded('seller', fn (): array => $this->partyPayload($this->seller)),
            'other_party' => $otherParty === null ? null : $this->partyPayload($otherParty),
            'unread_count' => (int) ($this->unread_count ?? 0),
            'last_message' => $this->whenLoaded(
                'latestMessage',
                fn () => $this->latestMessage ? new ListingMessageResource($this->latestMessage) : null,
            ),
            'messages' => ListingMessageResource::collection($this->whenLoaded('messages')),
            'last_message_at' => $this->last_message_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    /**
     * @return array{id: int, name: string, avatar: string|null}
     */
    private function partyPayload(User $party): array
    {
        return [
            'id' => $party->id,
            'name' => $party->name,
            'avatar' => Media::url($party->avatar),
        ];
    }
}
