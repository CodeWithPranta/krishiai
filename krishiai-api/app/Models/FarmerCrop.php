<?php

namespace App\Models;

use App\CropStatus;
use Database\Factories\FarmerCropFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'crop_name', 'variety', 'land_area', 'planting_date', 'status'])]
class FarmerCrop extends Model
{
    /** @use HasFactory<FarmerCropFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'land_area' => 'decimal:2',
            'planting_date' => 'date',
            'status' => CropStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
