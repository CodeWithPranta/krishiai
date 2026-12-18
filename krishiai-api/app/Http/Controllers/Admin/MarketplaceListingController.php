<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\MarketplaceListingResource;
use App\ListingModeration;
use App\ListingStatus;
use App\Models\MarketplaceListing;
use App\PreferredLanguage;
use App\Services\WebPushNotifier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MarketplaceListingController extends Controller
{
    /**
     * Moderate every marketplace listing, including sold items.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'category' => ['sometimes', 'string', Rule::exists('listing_categories', 'slug')],
            'status' => ['sometimes', Rule::enum(ListingStatus::class)],
            'moderation' => ['sometimes', Rule::enum(ListingModeration::class)],
            'featured' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $listings = MarketplaceListing::query()
            ->with(['user', 'division', 'district', 'upazila', 'union'])
            ->when(
                filled($validated['search'] ?? null),
                fn ($query) => $query->where(function ($query) use ($validated): void {
                    $like = '%'.$validated['search'].'%';

                    $query->where('title_bn', 'like', $like)
                        ->orWhere('title_en', 'like', $like)
                        ->orWhere('village', 'like', $like)
                        ->orWhere('contact_phone', 'like', $like);
                }),
            )
            ->when(
                filled($validated['category'] ?? null),
                fn ($query) => $query->where('category', $validated['category']),
            )
            ->when(
                filled($validated['status'] ?? null),
                fn ($query) => $query->where('status', $validated['status']),
            )
            ->when(
                filled($validated['moderation'] ?? null),
                fn ($query) => $query->where('moderation_status', $validated['moderation']),
            )
            ->when(
                isset($validated['featured']),
                fn ($query) => $query->where('is_featured', (bool) $validated['featured']),
            )
            ->latest()
            ->paginate($validated['per_page'] ?? 20)
            ->withQueryString();

        return MarketplaceListingResource::collection($listings);
    }

    /**
     * Pin or unpin a listing on the marketplace homepage.
     */
    public function toggleFeatured(MarketplaceListing $listing): MarketplaceListingResource
    {
        $listing->update(['is_featured' => ! $listing->is_featured]);
        $listing->refresh()->load(['user', 'division', 'district', 'upazila', 'union']);

        return new MarketplaceListingResource($listing);
    }

    /**
     * Approve or reject a listing before it is published.
     *
     * The seller receives a push notification when the decision changes.
     */
    public function moderate(
        Request $request,
        MarketplaceListing $listing,
        WebPushNotifier $notifier,
    ): MarketplaceListingResource {
        $validated = $request->validate([
            'moderation_status' => ['required', Rule::enum(ListingModeration::class)],
        ]);

        $previous = $listing->moderation_status;

        $listing->update(['moderation_status' => $validated['moderation_status']]);
        $listing->refresh()->load(['user', 'division', 'district', 'upazila', 'union']);

        if ($previous !== $listing->moderation_status) {
            $this->pushModerationResult($notifier, $listing);
        }

        return new MarketplaceListingResource($listing);
    }

    /**
     * Tell the seller whether their listing was approved or rejected.
     */
    private function pushModerationResult(
        WebPushNotifier $notifier,
        MarketplaceListing $listing,
    ): void {
        $seller = $listing->user;

        if ($seller === null) {
            return;
        }

        $approved = $listing->moderation_status === ListingModeration::Approved;
        $bangla = $seller->preferred_language === PreferredLanguage::Bn;
        $title = Str::limit($listing->title_en ?: $listing->title_bn, 40);

        $notifier->sendToUser($seller, [
            'title' => $approved
                ? ($bangla ? 'বিজ্ঞাপন অনুমোদিত হয়েছে' : 'Listing approved')
                : ($bangla ? 'বিজ্ঞাপনে পরিবর্তন প্রয়োজন' : 'Listing needs changes'),
            'body' => $approved
                ? ($bangla
                    ? 'আপনার বিজ্ঞাপন "'.$title.'" এখন প্রকাশিত হয়েছে।'
                    : 'Your listing "'.$title.'" is now live.')
                : ($bangla
                    ? 'আপনার বিজ্ঞাপন "'.$title.'" অনুমোদিত হয়নি। সম্পাদনা করে আবার জমা দিন।'
                    : 'Your listing "'.$title.'" was not approved. Edit and resubmit.'),
            'url' => '/my-listings',
        ]);
    }

    /**
     * Delete a listing during moderation. Its images are removed by the observer.
     */
    public function destroy(MarketplaceListing $listing): Response
    {
        $listing->delete();

        return response()->noContent();
    }
}
