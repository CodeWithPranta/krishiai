<?php

namespace App\Http\Controllers;

use App\Http\Resources\ListingCategoryResource;
use App\Http\Resources\MarketplaceListingResource;
use App\Http\Resources\MedicineResource;
use App\ListingStatus;
use App\Models\ListingCategory;
use App\Models\MarketplaceListing;
use App\Models\Medicine;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    /**
     * Resolve the first-screen home payload in a single public request.
     */
    public function index(): JsonResponse
    {
        $categories = ListingCategory::query()
            ->active()
            ->ordered()
            ->get();

        $listings = MarketplaceListing::query()
            ->with(['user', 'division', 'district', 'upazila', 'union'])
            ->approved()
            ->where('status', ListingStatus::Available->value)
            ->where('is_featured', true)
            ->orderByDesc('is_featured')
            ->latest()
            ->limit(6)
            ->get();

        $medicines = Medicine::query()
            ->where('is_featured', true)
            ->orderByDesc('is_featured')
            ->orderBy('brand_name')
            ->limit(4)
            ->get();

        return response()->json([
            'data' => [
                'settings' => SiteSetting::publicValues(),
                'categories' => ListingCategoryResource::collection($categories)->resolve(),
                'listings' => MarketplaceListingResource::collection($listings)->resolve(),
                'medicines' => MedicineResource::collection($medicines)->resolve(),
            ],
        ]);
    }
}
