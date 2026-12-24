<?php

namespace App\Models;

use App\CropSaleUnit;
use Database\Factories\FarmerCropSaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['farmer_crop_id', 'sale_date', 'amount', 'quantity', 'unit', 'notes'])]
class FarmerCropSale extends Model
{
    /** @use HasFactory<FarmerCropSaleFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'amount' => 'decimal:2',
            'quantity' => 'decimal:2',
            'unit' => CropSaleUnit::class,
        ];
    }

    public function farmerCrop(): BelongsTo
    {
        return $this->belongsTo(FarmerCrop::class);
    }
}
