<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AiResponseCacheResource;
use App\Models\AiResponseCache;
use App\PreferredLanguage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class AiResponseCacheController extends Controller
{
    /**
     * Monitor cached AI answers, including organic fallback questions.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'language' => ['sometimes', Rule::enum(PreferredLanguage::class)],
            'organic_fallback' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $caches = AiResponseCache::query()
            ->when(
                filled($validated['search'] ?? null),
                fn ($query) => $query->where('normalized_question', 'like', '%'.$validated['search'].'%'),
            )
            ->when(
                filled($validated['language'] ?? null),
                fn ($query) => $query->where('language', $validated['language']),
            )
            ->when(
                isset($validated['organic_fallback']),
                fn ($query) => $validated['organic_fallback']
                    ? $query->whereNull('medicine_ids')
                    : $query->whereNotNull('medicine_ids'),
            )
            ->latest()
            ->paginate($validated['per_page'] ?? 20)
            ->withQueryString();

        return AiResponseCacheResource::collection($caches);
    }

    /**
     * Remove a cached AI answer so the next identical question is re-run.
     */
    public function destroy(AiResponseCache $aiCache): Response
    {
        $aiCache->delete();

        return response()->noContent();
    }
}
