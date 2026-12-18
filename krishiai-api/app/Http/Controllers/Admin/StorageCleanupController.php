<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Media;
use App\Models\ChatMessage;
use App\Models\MarketplaceListing;
use Illuminate\Http\JsonResponse;

class StorageCleanupController extends Controller
{
    /**
     * Delete listing and chat images that are no longer referenced by the database.
     */
    public function __invoke(): JsonResponse
    {
        $disk = Media::disk();

        $referenced = array_merge(
            MarketplaceListing::query()
                ->pluck('images')
                ->flatten()
                ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
                ->values()
                ->all(),
            ChatMessage::query()
                ->whereNotNull('image_path')
                ->pluck('image_path')
                ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
                ->values()
                ->all(),
        );

        $files = array_merge(
            $disk->allFiles('listings'),
            $disk->allFiles('chat'),
        );

        $orphans = array_values(array_diff($files, $referenced));

        $freedBytes = 0;

        foreach ($orphans as $orphan) {
            $freedBytes += $disk->size($orphan);
        }

        if ($orphans !== []) {
            $disk->delete($orphans);
        }

        return response()->json([
            'data' => [
                'deleted_files' => count($orphans),
                'freed_bytes' => $freedBytes,
            ],
        ]);
    }
}
