<?php

namespace App\Models;

use App\CropExpenseCategory;
use Database\Factories\FarmerCropExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['farmer_crop_id', 'expense_date', 'category', 'item_name', 'cost', 'notes'])]
class FarmerCropExpense extends Model
{
    /** @use HasFactory<FarmerCropExpenseFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'category' => CropExpenseCategory::class,
            'cost' => 'decimal:2',
        ];
    }

    public function farmerCrop(): BelongsTo
    {
        return $this->belongsTo(FarmerCrop::class);
    }
}
