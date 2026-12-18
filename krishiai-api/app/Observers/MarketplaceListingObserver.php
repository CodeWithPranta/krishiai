<?php

namespace App\Observers;

use App\Models\MarketplaceListing;
use Illuminate\Support\Facades\Storage;

class MarketplaceListingObserver
{
    /**
     * Remove the listing's uploaded images from storage once it is deleted.
     *
     * Images live on the application's default disk (the same disk uploads
     * are written to), so cleanup must target that disk as well.
     */
    public function deleted(MarketplaceListing $marketplaceListing): void
    {
        $imagePaths = array_filter($marketplaceListing->images ?? [], 'is_string');

        if ($imagePaths === []) {
            return;
        }

        Storage::disk(config('filesystems.default'))->delete(array_values($imagePaths));
    }
}
