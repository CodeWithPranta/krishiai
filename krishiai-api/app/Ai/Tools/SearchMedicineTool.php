<?php

namespace App\Ai\Tools;

use App\Models\Medicine;
use App\PreferredLanguage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchMedicineTool implements Tool
{
    /**
     * Registered medicines matched by the latest search.
     *
     * @var Collection<int, Medicine>
     */
    public Collection $matches;

    /**
     * Whether the model actually performed a medicine search.
     */
    public bool $wasSearched = false;

    public function __construct(public PreferredLanguage $language = PreferredLanguage::Bn)
    {
        $this->matches = collect();
    }

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Search the KrishiAI registered product database of medicines, seeds, fertilizers and growth regulators by crop, disease, product or variety name. Returns company brands, varieties, origins, dosages or seed rates, application methods and features. Use this before answering any question about a specific product or seed variety, and before recommending any chemical, organic or seed product.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $this->wasSearched = true;

        $terms = collect([
            $request['crop'] ?? null,
            $request['disease'] ?? null,
            $request['keyword'] ?? null,
        ])
            ->filter(fn (mixed $term): bool => is_string($term) && mb_strlen(trim($term)) >= 2)
            ->map(fn (string $term): string => trim($term))
            ->unique()
            ->values();

        if ($terms->isEmpty()) {
            $this->matches = collect();

            return 'No crop, disease or keyword with at least two characters was provided. Ask the farmer for the crop name and the main symptom.';
        }

        $query = Medicine::query()->where(function ($query) use ($terms): void {
            foreach ($terms as $term) {
                $like = '%'.$term.'%';

                $query->orWhere('target_crops', 'like', $like)
                    ->orWhere('target_diseases', 'like', $like)
                    ->orWhere('brand_name', 'like', $like)
                    ->orWhere('variety', 'like', $like)
                    ->orWhere('origin', 'like', $like)
                    ->orWhere('generic_name', 'like', $like);
            }
        });

        $this->matches = $query
            ->orderByDesc('is_featured')
            ->orderBy('brand_name')
            ->limit(5)
            ->get();

        if ($this->matches->isEmpty()) {
            return 'No matching registered medicine was found in the KrishiAI database for these keywords. Do not invent a product; suggest organic or cultural remedies instead.';
        }

        $payload = $this->matches
            ->map(fn (Medicine $medicine): array => [
                'brand_name' => $medicine->brand_name,
                'generic_name' => $medicine->generic_name,
                'variety' => $medicine->variety,
                'company_name' => $medicine->company_name,
                'origin' => $medicine->origin,
                'category' => $medicine->category->value,
                'target_crops' => $medicine->target_crops,
                'target_diseases' => $medicine->target_diseases,
                'dosage' => $this->language === PreferredLanguage::Bn
                    ? $medicine->dosage_bn
                    : $medicine->dosage_en,
                'application_method' => $this->language === PreferredLanguage::Bn
                    ? $medicine->application_method_bn
                    : $medicine->application_method_en,
                'features' => $this->language === PreferredLanguage::Bn
                    ? $medicine->features_bn
                    : $medicine->features_en,
                'is_organic' => $medicine->is_organic,
            ])
            ->values()
            ->all();

        return (string) json_encode([
            'match_count' => count($payload),
            'medicines' => $payload,
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'crop' => $schema->string()->description('Crop name in English or Bangla, for example rice, tomato, brinjal, mango, fodder grass.'),
            'disease' => $schema->string()->description('Suspected disease or pest name in English or Bangla, for example blast, late blight, stem borer.'),
            'keyword' => $schema->string()->description('Product, brand or seed variety name, or any other symptom keyword, for example Rumin, Win 606, yellow leaf.'),
        ];
    }
}
