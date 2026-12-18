<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreListingCategoryRequest;
use App\Http\Requests\UpdateListingCategoryRequest;
use App\Http\Resources\ListingCategoryResource;
use App\Models\ListingCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class ListingCategoryController extends Controller
{
    /**
     * List every category, including inactive ones and their listing counts.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = ListingCategory::query()
            ->withCount('listings')
            ->ordered()
            ->get();

        return ListingCategoryResource::collection($categories);
    }

    /**
     * Create a marketplace category.
     */
    public function store(StoreListingCategoryRequest $request): JsonResponse
    {
        $category = ListingCategory::create($request->validated());

        return (new ListingCategoryResource($category->loadCount('listings')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update a marketplace category.
     */
    public function update(UpdateListingCategoryRequest $request, ListingCategory $listingCategory): ListingCategoryResource
    {
        $listingCategory->update($request->validated());

        return new ListingCategoryResource($listingCategory->refresh()->loadCount('listings'));
    }

    /**
     * Delete an unused marketplace category.
     */
    public function destroy(ListingCategory $listingCategory): Response
    {
        if ($listingCategory->listings()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'This category is still used by listings. Move or delete those listings first.',
            ]);
        }

        $listingCategory->delete();

        return response()->noContent();
    }
}
