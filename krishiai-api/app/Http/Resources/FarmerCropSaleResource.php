<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FarmerCropSaleResource extends JsonResource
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
            'farmer_crop_id' => $this->farmer_crop_id,
            'sale_date' => $this->sale_date?->toDateString(),
            'amount' => (float) $this->amount,
            'quantity' => $this->quantity === null ? null : (float) $this->quantity,
            'unit' => $this->unit,
            'unit_price' => $this->unitPrice(),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * The price paid per sold unit, when both were recorded.
     */
    private function unitPrice(): ?float
    {
        if ($this->quantity === null || (float) $this->quantity <= 0) {
            return null;
        }

        return round((float) $this->amount / (float) $this->quantity, 2);
    }
}
