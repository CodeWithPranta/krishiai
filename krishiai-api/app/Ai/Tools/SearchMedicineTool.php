<?php

namespace App\Ai\Tools;

use App\Models\Medicine;
use App\PreferredLanguage;
use App\Support\CropDoctorScope;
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

    public function __construct(
        public PreferredLanguage $language = PreferredLanguage::Bn,
        private ?string $userQuestion = null,
        private bool $hasImage = false,
    ) {
        $this->matches = collect();
    }

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Search the KrishiAI registered product database of medicines, fertilizers, growth regulators and seeds by crop, disease, product or variety name. For a disease or pest problem, use it to find treatment products only when the farmer described the problem. Do not use it to mix seed varieties into a treatment answer. Use it for seed questions only when the farmer asks about seed selection, variety or sowing. Returns company brands, varieties, origins, dosages or seed rates, application methods and features.';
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

        if ($this->userQuestion !== null) {
            $this->applyQuestionScope();
        }

        if ($this->matches->isEmpty()) {
            return 'These products do not fit the question. Do not recommend a medicine without a described crop problem or symptom, do not mix seeds into a treatment answer, and ask a short follow-up question if the crop problem is unclear.';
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
     * Keep only matches that fit the farmer's question and current context.
     */
    private function applyQuestionScope(): void
    {
        $scope = new CropDoctorScope;
        $question = (string) $this->userQuestion;
        $filtered = $scope->filterRecommendations($this->matches, $question, $this->hasImage);

        // Allow a direct name lookup for product information, but never for a
        // generic medicine or treatment request without a described problem.
        if ($filtered->isEmpty() && ! $scope->asksForMedicine($question)) {
            $filtered = $this->matches
                ->filter(fn (Medicine $medicine): bool => $this->mentionsProduct($medicine, $question))
                ->values();
        }

        $this->matches = $filtered->values();
    }

    /**
     * Check whether the farmer named this product or variety directly.
     */
    private function mentionsProduct(Medicine $medicine, string $question): bool
    {
        $haystack = mb_strtolower($question);

        foreach ([$medicine->brand_name, $medicine->variety, $medicine->generic_name] as $name) {
            if (! is_string($name) || mb_strlen(trim($name)) < 2) {
                continue;
            }

            if (str_contains($haystack, mb_strtolower(trim($name)))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'crop' => $schema->string()->description('Crop name in English or Bangla, for example rice, tomato, brinjal, mango, fodder grass.'),
            'disease' => $schema->string()->description('Suspected disease or pest name in English or Bangla, for example blast, late blight, stem borer. Only provide for a described problem.'),
            'keyword' => $schema->string()->description('Product, brand or seed variety name, or any other symptom keyword, for example Rumin, Win 606, yellow leaf.'),
        ];
    }
}
