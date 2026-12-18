<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListMarketplaceListingsRequest;
use App\Http\Requests\StoreMarketplaceListingRequest;
use App\Http\Requests\UpdateMarketplaceListingRequest;
use App\Http\Resources\MarketplaceListingResource;
use App\ListingModeration;
use App\ListingStatus;
use App\Media;
use App\Models\MarketplaceListing;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class MarketplaceListingController extends Controller
{
    /**
     * The relations every listing payload exposes.
     *
     * @var array<int, string>
     */
    private const RELATIONS = ['user', 'division', 'district', 'upazila', 'union'];

    /**
     * Public marketplace feed with hierarchical location filters.
     */
    public function index(ListMarketplaceListingsRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $listings = MarketplaceListing::query()
            ->with(self::RELATIONS)
            ->approved()
            ->where('status', $filters['status'] ?? ListingStatus::Available->value)
            ->when(
                filled($filters['division_id'] ?? null),
                fn ($query) => $query->where('division_id', $filters['division_id']),
            )
            ->when(
                filled($filters['district_id'] ?? null),
                fn ($query) => $query->where('district_id', $filters['district_id']),
            )
            ->when(
                filled($filters['upazila_id'] ?? null),
                fn ($query) => $query->where('upazila_id', $filters['upazila_id']),
            )
            ->when(
                filled($filters['union_id'] ?? null),
                fn ($query) => $query->where('union_id', $filters['union_id']),
            )
            ->when(
                filled($filters['village'] ?? null),
                fn ($query) => $query->where('village', 'like', '%'.$filters['village'].'%'),
            )
            ->when(
                filled($filters['category'] ?? null),
                fn ($query) => $query->where('category', $filters['category']),
            )
            ->when(
                isset($filters['featured']),
                fn ($query) => $query->where('is_featured', (bool) $filters['featured']),
            )
            ->when(
                filled($filters['search'] ?? null),
                fn ($query) => $query->where(function ($query) use ($filters): void {
                    $like = '%'.$filters['search'].'%';

                    $query->where('title_bn', 'like', $like)
                        ->orWhere('title_en', 'like', $like)
                        ->orWhere('description_bn', 'like', $like)
                        ->orWhere('description_en', 'like', $like);
                }),
            )
            ->orderByDesc('is_featured')
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return MarketplaceListingResource::collection($listings);
    }

    /**
     * Show a single listing and count the view.
     *
     * Pending or rejected listings are only visible to their owner and admins.
     */
    #[PathParameter('listing', 'Listing slug (legacy numeric ids also work).', type: 'string', example: 'deshi-ducks-live')]
    public function show(Request $request, MarketplaceListing $listing): MarketplaceListingResource
    {
        $viewer = $request->user('sanctum');

        abort_unless(
            $listing->moderation_status === ListingModeration::Approved
                || $viewer?->id === $listing->user_id
                || $viewer?->isAdmin(),
            404,
        );

        $listing->increment('views_count');
        $listing->refresh()->load(self::RELATIONS);

        return new MarketplaceListingResource($listing);
    }

    /**
     * Publish a new listing with a complete location hierarchy and photos.
     */
    public function store(StoreMarketplaceListingRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $images = Media::storeMany(
            $request->file('images', []),
            'listings/'.$request->user()->id,
        );

        $listing = MarketplaceListing::create([
            'user_id' => $request->user()->id,
            ...Arr::only($validated, [
                'title_bn',
                'title_en',
                'category',
                'description_bn',
                'description_en',
                'expected_price',
                'unit',
                'is_negotiable',
                'available_quantity',
                'division_id',
                'district_id',
                'upazila_id',
                'union_id',
                'village',
                'contact_phone',
            ]),
            'images' => $images === [] ? null : $images,
            'status' => ListingStatus::Available,
            'moderation_status' => ListingModeration::Pending,
        ]);

        return (new MarketplaceListingResource($listing->load(self::RELATIONS)))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update a listing owned by the authenticated user.
     */
    public function update(
        UpdateMarketplaceListingRequest $request,
        MarketplaceListing $listing,
    ): MarketplaceListingResource {
        $this->authorize('update', $listing);

        $user = $request->user();

        if ($user->phone_verified_at === null || blank($user->phone)) {
            throw ValidationException::withMessages([
                'contact_phone' => 'Verify your phone number in your profile before publishing a listing.',
            ]);
        }

        $validated = $request->validated();
        $attributes = Arr::except($validated, ['images', 'removed_images']);

        if ($request->hasAny(['images', 'removed_images'])) {
            $attributes['images'] = $this->syncImages($request, $listing);
        }

        // Editing a rejected listing puts it back in the admin review queue.
        if ($listing->moderation_status === ListingModeration::Rejected) {
            $attributes['moderation_status'] = ListingModeration::Pending;
        }

        $listing->update($attributes);
        $listing->refresh()->load(self::RELATIONS);

        return new MarketplaceListingResource($listing);
    }

    /**
     * Delete a listing owned by the authenticated user.
     */
    public function destroy(MarketplaceListing $listing): Response
    {
        $this->authorize('delete', $listing);

        $listing->delete();

        return response()->noContent();
    }

    /**
     * Merge remaining images with newly uploaded files and remove deleted files.
     *
     * @return array<int, string>
     */
    private function syncImages(UpdateMarketplaceListingRequest $request, MarketplaceListing $listing): array
    {
        $current = array_values(array_filter($listing->images ?? [], 'is_string'));
        $removed = array_values(array_intersect($current, $request->validated('removed_images', [])));

        Media::delete($removed);

        $remaining = array_values(array_diff($current, $removed));
        $uploaded = Media::storeMany(
            $request->file('images', []),
            'listings/'.$listing->user_id,
        );

        $kept = array_slice([...$remaining, ...$uploaded], 0, 6);

        // Photos beyond the six-limit were just uploaded, so free them too.
        Media::delete(array_values(array_diff([...$remaining, ...$uploaded], $kept)));

        return $kept;
    }
}
