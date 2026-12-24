<?php

namespace App\Models;

use App\CropStatus;
use App\LandAreaUnit;
use Database\Factories\FarmerCropFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'crop_name', 'variety', 'land_area', 'land_area_unit', 'planting_date', 'status'])]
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
            'land_area_unit' => LandAreaUnit::class,
            'planting_date' => 'date',
            'status' => CropStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(FarmerCropExpense::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(FarmerCropSale::class);
    }

    /**
     * Eager load the expense and sales totals, optionally for one calendar year only.
     */
    public function scopeWithLedgerTotals(Builder $query, ?int $year = null): Builder
    {
        return $query
            ->withSum(
                ['expenses as total_expenses' => fn (Builder $expenses) => $year === null
                    ? $expenses
                    : $expenses->whereBetween('expense_date', self::yearRange($year))],
                'cost',
            )
            ->withSum(
                ['sales as total_sales' => fn (Builder $sales) => $year === null
                    ? $sales
                    : $sales->whereBetween('sale_date', self::yearRange($year))],
                'amount',
            );
    }

    /**
     * Limit the query to crops planted in the given year or with a ledger entry in it.
     */
    public function scopeInYear(Builder $query, int $year): Builder
    {
        [$start, $end] = self::yearRange($year);

        return $query->where(function (Builder $crop) use ($start, $end): void {
            $crop->whereHas('expenses', fn (Builder $expenses) => $expenses->whereBetween('expense_date', [$start, $end]))
                ->orWhereHas('sales', fn (Builder $sales) => $sales->whereBetween('sale_date', [$start, $end]))
                ->orWhereBetween('planting_date', [$start, $end])
                ->orWhere(function (Builder $undated) use ($start, $end): void {
                    // A crop without a planting date belongs to the year it was added.
                    $undated->whereNull('planting_date')->whereBetween('created_at', [$start, $end]);
                });
        });
    }

    /**
     * The first and last moment of a calendar year.
     *
     * @return array{string, string}
     */
    private static function yearRange(int $year): array
    {
        return [$year.'-01-01 00:00:00', $year.'-12-31 23:59:59'];
    }
}
