<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FarmerCropResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $totalExpenses = (float) ($this->total_expenses ?? 0);
        $totalSales = (float) ($this->total_sales ?? 0);

        return [
            'id' => $this->id,
            'crop_name' => $this->crop_name,
            'variety' => $this->variety,
            'land_area' => $this->land_area === null ? null : (float) $this->land_area,
            'land_area_unit' => $this->land_area_unit,
            'planting_date' => $this->planting_date?->toDateString(),
            'status' => $this->status,
            'total_expenses' => $totalExpenses,
            'total_sales' => $totalSales,
            'profit' => round($totalSales - $totalExpenses, 2),
            'expenses' => FarmerCropExpenseResource::collection($this->whenLoaded('expenses')),
            'sales' => FarmerCropSaleResource::collection($this->whenLoaded('sales')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
