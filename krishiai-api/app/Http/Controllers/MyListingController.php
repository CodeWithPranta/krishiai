<?php

namespace App\Http\Controllers;

use App\Http\Resources\MarketplaceListingResource;
use App\ListingStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class MyListingController extends Controller
{
    /**
     * List the authenticated seller's listings, including sold items.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::enum(ListingStatus::class)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $listings = $request->user()
            ->marketplaceListings()
            ->with(['division', 'district', 'upazila', 'union'])
            ->when(
                filled($validated['status'] ?? null),
                fn ($query) => $query->where('status', $validated['status']),
            )
            ->latest()
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return MarketplaceListingResource::collection($listings);
    }
}
