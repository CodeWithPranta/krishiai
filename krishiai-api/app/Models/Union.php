<?php

namespace App\Models;

use Database\Factories\UnionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['upazila_id', 'name_en', 'name_bn'])]
class Union extends Model
{
    /** @use HasFactory<UnionFactory> */
    use HasFactory;

    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function marketplaceListings(): HasMany
    {
        return $this->hasMany(MarketplaceListing::class);
    }
}
