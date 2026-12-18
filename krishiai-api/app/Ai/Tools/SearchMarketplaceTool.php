<?php

namespace App\Ai\Tools;

use App\ListingStatus;
use App\Models\MarketplaceListing;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchMarketplaceTool implements Tool
{
    /**
     * Listings matched by the latest search.
     *
     * @var Collection<int, MarketplaceListing>
     */
    public Collection $matches;

    /**
     * Whether the model actually performed a marketplace search.
     */
    public bool $wasSearched = false;

    public function __construct()
    {
        $this->matches = collect();
    }

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Search active listings on the KrishiAI Digital Haat marketplace by produce, livestock, fish, craft or village. Returns prices, units, seller contact details and listing links. Use this when a farmer asks where to buy or sell something.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $this->wasSearched = true;

        $keyword = $request['keyword'] ?? null;

        if (! is_string($keyword) || mb_strlen(trim($keyword)) < 2) {
            $this->matches = collect();

            return 'No marketplace keyword with at least two characters was provided. Ask what the farmer wants to buy or sell.';
        }

        $like = '%'.trim($keyword).'%';

        $this->matches = MarketplaceListing::query()
            ->with(['district', 'upazila', 'union'])
            ->approved()
            ->where('status', ListingStatus::Available)
            ->where(function ($query) use ($like): void {
                $query->where('title_bn', 'like', $like)
                    ->orWhere('title_en', 'like', $like)
                    ->orWhere('description_bn', 'like', $like)
                    ->orWhere('description_en', 'like', $like);
            })
            ->latest()
            ->limit(5)
            ->get();

        if ($this->matches->isEmpty()) {
            return 'No active marketplace listing matched these keywords.';
        }

        $baseUrl = rtrim((string) config('app.frontend_url'), '/');

        $payload = $this->matches
            ->map(fn (MarketplaceListing $listing): array => [
                'id' => $listing->id,
                'title' => $listing->title_en ?: $listing->title_bn,
                'price' => (float) $listing->expected_price,
                'unit' => $listing->unit,
                'village' => $listing->village,
                'district' => $listing->district?->name_en,
                'contact_phone' => $listing->contact_phone,
                'url' => $baseUrl.'/listings/'.$listing->slug,
            ])
            ->values()
            ->all();

        return (string) json_encode([
            'match_count' => count($payload),
            'listings' => $payload,
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'keyword' => $schema->string()->required()->description('What the farmer wants to buy or sell, for example duck, shrimp, jute rope, tomato.'),
        ];
    }
}
