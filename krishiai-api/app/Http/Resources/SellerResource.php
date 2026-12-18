<?php

namespace App\Http\Resources;

use App\Media;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class SellerResource extends JsonResource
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
            'avatar' => Media::url($this->avatar),
            'is_verified_seller' => (bool) $this->is_verified_seller,
            'member_since' => $this->created_at?->toDateString(),
        ];
    }
}
