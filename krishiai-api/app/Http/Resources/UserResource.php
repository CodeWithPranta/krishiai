<?php

namespace App\Http\Resources;

use App\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'phone_verified' => $this->phone_verified_at !== null,
            'phone_verified_at' => $this->phone_verified_at?->toISOString(),
            'pending_phone' => $this->pending_phone,
            'avatar' => Media::url($this->avatar),
            'provider' => $this->provider,
            'role' => $this->role,
            'preferred_language' => $this->preferred_language,
            'is_verified_seller' => (bool) $this->is_verified_seller,
            'division_id' => $this->division_id,
            'district_id' => $this->district_id,
            'upazila_id' => $this->upazila_id,
            'union_id' => $this->union_id,
            'village' => $this->village,
            'location' => $this->locationPayload(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    /**
     * Build the nested location payload when the relations were loaded.
     *
     * @return array<string, mixed>|null
     */
    private function locationPayload(): ?array
    {
        if (! $this->relationLoaded('division')) {
            return null;
        }

        return [
            'division' => $this->whenLoaded('division', fn () => new LocationResource($this->division)),
            'district' => $this->whenLoaded('district', fn () => new LocationResource($this->district)),
            'upazila' => $this->whenLoaded('upazila', fn () => new LocationResource($this->upazila)),
            'union' => $this->whenLoaded('union', fn () => new LocationResource($this->union)),
            'village' => $this->village,
        ];
    }
}
