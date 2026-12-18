<?php

namespace App\Http\Resources;

use App\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MarketplaceListingResource extends JsonResource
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
            'slug' => $this->slug,
            'title_bn' => $this->title_bn,
            'title_en' => $this->title_en,
            'category' => $this->category,
            'description_bn' => $this->description_bn,
            'description_en' => $this->description_en,
            'expected_price' => (float) $this->expected_price,
            'unit' => $this->unit,
            'is_negotiable' => (bool) $this->is_negotiable,
            'available_quantity' => $this->available_quantity === null
                ? null
                : (float) $this->available_quantity,
            'images' => $this->imageUrls(),
            'image_paths' => array_values(array_filter($this->images ?? [], 'is_string')),
            'location' => [
                'division' => $this->whenLoaded('division', fn () => new LocationResource($this->division)),
                'district' => $this->whenLoaded('district', fn () => new LocationResource($this->district)),
                'upazila' => $this->whenLoaded('upazila', fn () => new LocationResource($this->upazila)),
                'union' => $this->whenLoaded('union', fn () => new LocationResource($this->union)),
                'village' => $this->village,
            ],
            'contact_phone' => $this->contact_phone,
            'status' => $this->status,
            'moderation_status' => $this->moderation_status,
            'is_featured' => (bool) $this->is_featured,
            'views_count' => (int) $this->views_count,
            'seller' => $this->whenLoaded('user', fn () => new SellerResource($this->user)),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Resolve stored image paths into public URLs.
     *
     * @return array<int, string>
     */
    private function imageUrls(): array
    {
        return array_values(array_map(
            fn (string $path): string => Media::url($path),
            array_filter($this->images ?? [], 'is_string'),
        ));
    }
}
