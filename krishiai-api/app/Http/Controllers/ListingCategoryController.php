<?php

namespace App\Http\Controllers;

use App\Http\Resources\ListingCategoryResource;
use App\Models\ListingCategory;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListingCategoryController extends Controller
{
    /**
     * List the active marketplace categories in display order.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = ListingCategory::query()
            ->active()
            ->ordered()
            ->get();

        return ListingCategoryResource::collection($categories);
    }
}
