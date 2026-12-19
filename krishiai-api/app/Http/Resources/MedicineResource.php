<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicineResource extends JsonResource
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
            'brand_name' => $this->brand_name,
            'generic_name' => $this->generic_name,
            'variety' => $this->variety,
            'company_name' => $this->company_name,
            'origin' => $this->origin,
            'category' => $this->category,
            'target_crops' => $this->target_crops,
            'target_diseases' => $this->target_diseases,
            'dosage_bn' => $this->dosage_bn,
            'dosage_en' => $this->dosage_en,
            'application_method_bn' => $this->application_method_bn,
            'application_method_en' => $this->application_method_en,
            'features_bn' => $this->features_bn,
            'features_en' => $this->features_en,
            'is_organic' => (bool) $this->is_organic,
            'is_featured' => (bool) $this->is_featured,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
