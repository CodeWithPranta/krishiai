<?php

namespace App\Models;

use App\PreferredLanguage;
use App\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

#[Fillable([
    'name',
    'email',
    'password',
    'phone',
    'phone_verified_at',
    'pending_phone',
    'avatar',
    'provider',
    'provider_id',
    'role',
    'preferred_language',
    'division_id',
    'district_id',
    'upazila_id',
    'union_id',
    'village',
    'is_verified_seller',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified_seller' => 'boolean',
            'role' => UserRole::class,
            'preferred_language' => PreferredLanguage::class,
        ];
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

    public function farmerCrops(): HasMany
    {
        return $this->hasMany(FarmerCrop::class);
    }

    public function farmerCropExpenses(): HasManyThrough
    {
        return $this->hasManyThrough(FarmerCropExpense::class, FarmerCrop::class);
    }

    public function farmerCropSales(): HasManyThrough
    {
        return $this->hasManyThrough(FarmerCropSale::class, FarmerCrop::class);
    }

    public function chatSessions(): HasMany
    {
        return $this->hasMany(ChatSession::class);
    }

    public function marketplaceListings(): HasMany
    {
        return $this->hasMany(MarketplaceListing::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /**
     * Determine whether the user may access the admin panel.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Eager load the user's full location hierarchy.
     */
    public function loadLocation(): static
    {
        return $this->load(['division', 'district', 'upazila', 'union']);
    }
}
