<?php

namespace App\Models;

use App\ListingModeration;
use App\ListingStatus;
use App\Observers\MarketplaceListingObserver;
use App\Support\SeoSlug;
use Database\Factories\MarketplaceListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(MarketplaceListingObserver::class)]
#[Fillable([
    'user_id',
    'slug',
    'title_bn',
    'title_en',
    'category',
    'description_bn',
    'description_en',
    'expected_price',
    'unit',
    'is_negotiable',
    'available_quantity',
    'images',
    'division_id',
    'district_id',
    'upazila_id',
    'union_id',
    'village',
    'contact_phone',
    'status',
    'moderation_status',
    'is_featured',
    'views_count',
])]
class MarketplaceListing extends Model
{
    /** @use HasFactory<MarketplaceListingFactory> */
    use HasFactory;

    /**
     * Generate a readable slug before the listing is first persisted.
     */
    protected static function booted(): void
    {
        static::saving(function (MarketplaceListing $listing): void {
            if (blank($listing->slug)) {
                $listing->slug = SeoSlug::unique(
                    (string) ($listing->title_en ?: $listing->title_bn),
                    $listing->getTable(),
                    'listing',
                    $listing->id,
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
            'status' => ListingStatus::class,
            'moderation_status' => ListingModeration::class,
            'expected_price' => 'decimal:2',
            'available_quantity' => 'decimal:2',
            'is_negotiable' => 'boolean',
            'images' => 'array',
            'is_featured' => 'boolean',
            'views_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Limit the query to listings an admin has approved for the public.
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('moderation_status', ListingModeration::Approved);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function upazila(): BelongsTo
    {
        return $this->belongsTo(Upazila::class);
    }

    public function union(): BelongsTo
    {
        return $this->belongsTo(Union::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(ListingConversation::class, 'listing_id');
    }
}
