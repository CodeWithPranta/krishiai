<?php

namespace App\Models;

use App\MedicineCategory;
use App\Support\SeoSlug;
use Database\Factories\MedicineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'slug',
    'brand_name',
    'generic_name',
    'variety',
    'company_name',
    'origin',
    'category',
    'target_crops',
    'target_diseases',
    'dosage_bn',
    'dosage_en',
    'application_method_bn',
    'application_method_en',
    'features_bn',
    'features_en',
    'is_organic',
    'is_featured',
])]
class Medicine extends Model
{
    /** @use HasFactory<MedicineFactory> */
    use HasFactory;

    /**
     * Generate a readable slug before the medicine is first persisted.
     */
    protected static function booted(): void
    {
        static::saving(function (Medicine $medicine): void {
            if (blank($medicine->slug)) {
                $medicine->slug = SeoSlug::unique(
                    (string) ($medicine->brand_name ?: $medicine->generic_name),
                    $medicine->getTable(),
                    'medicine',
                    $medicine->id,
                );
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => MedicineCategory::class,
            'is_organic' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }
}
