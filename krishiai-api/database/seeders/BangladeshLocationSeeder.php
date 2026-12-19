<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Division;
use App\Models\Union;
use App\Models\Upazila;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class BangladeshLocationSeeder extends Seeder
{
    /**
     * Minimum name similarity treated as the same location during a resync.
     */
    private const MATCH_THRESHOLD = 0.8;

    /**
     * Ids of existing rows that matched the imported dataset, per table.
     *
     * @var array<string, array<int, true>>
     */
    private array $matched = [
        'divisions' => [],
        'districts' => [],
        'upazilas' => [],
        'unions' => [],
    ];

    /**
     * Import the complete Bangladesh administrative hierarchy
     * (Division -> Zila -> Upazila -> Union) from the open-source
     * bangladesh-location-data dataset.
     *
     * Existing rows are matched by Bangla name first and English name second,
     * so ids referenced by users and listings survive. Matched rows are
     * renamed to the canonical spelling, missing rows are created, and rows
     * that no longer exist in the dataset are removed at the end.
     */
    public function run(): void
    {
        $locations = $this->locations();

        $this->matched = array_map(fn (): array => [], $this->matched);

        DB::transaction(function () use ($locations): void {
            $divisions = Division::query()->get();

            foreach ($locations as $divisionData) {
                $division = $this->resolveLocation(
                    $divisions,
                    $divisionData,
                    fn (): Division => Division::query()->create([
                        'name_en' => $divisionData['en'],
                        'name_bn' => $divisionData['bn'],
                    ]),
                );

                $this->matched['divisions'][$division->id] = true;

                $districts = District::query()
                    ->where('division_id', $division->id)
                    ->get();

                foreach ($divisionData['districts'] as $districtData) {
                    $district = $this->resolveLocation(
                        $districts,
                        $districtData,
                        fn (): District => District::query()->create([
                            'division_id' => $division->id,
                            'name_en' => $districtData['en'],
                            'name_bn' => $districtData['bn'],
                        ]),
                    );

                    $this->matched['districts'][$district->id] = true;

                    $upazilas = Upazila::query()
                        ->where('district_id', $district->id)
                        ->get();

                    foreach ($districtData['upazilas'] as $upazilaData) {
                        $upazila = $this->resolveLocation(
                            $upazilas,
                            $upazilaData,
                            fn (): Upazila => Upazila::query()->create([
                                'district_id' => $district->id,
                                'name_en' => $upazilaData['en'],
                                'name_bn' => $upazilaData['bn'],
                            ]),
                        );

                        $this->matched['upazilas'][$upazila->id] = true;

                        $unions = Union::query()
                            ->where('upazila_id', $upazila->id)
                            ->get();

                        foreach ($upazilaData['unions'] as $unionData) {
                            $union = $this->resolveLocation(
                                $unions,
                                $unionData,
                                fn (): Union => Union::query()->create([
                                    'upazila_id' => $upazila->id,
                                    'name_en' => $unionData['en'],
                                    'name_bn' => $unionData['bn'],
                                ]),
                            );

                            $this->matched['unions'][$union->id] = true;
                        }
                    }
                }
            }

            $this->prune(Union::query(), 'unions');
            $this->prune(Upazila::query(), 'upazilas');
            $this->prune(District::query(), 'districts');
            $this->prune(Division::query(), 'divisions');
        });

        $this->command?->info(sprintf(
            'Bangladesh locations synced: %d divisions, %d districts, %d upazilas, %d unions.',
            count($this->matched['divisions']),
            count($this->matched['districts']),
            count($this->matched['upazilas']),
            count($this->matched['unions']),
        ));
    }

    /**
     * Load the generated dataset.
     *
     * @return array<int, array{en: string, bn: string, districts: array<int, array{en: string, bn: string, upazilas: array<int, array{en: string, bn: string, unions: array<int, array{en: string, bn: string}>}>}>}>
     */
    private function locations(): array
    {
        $path = database_path('seeders/data/bangladesh-locations.json');

        if (! File::exists($path)) {
            throw new RuntimeException(
                "Location dataset not found at {$path}. Run `npm run locations` in krishiai-web to generate it.",
            );
        }

        $locations = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($locations) || $locations === []) {
            throw new RuntimeException("Location dataset at {$path} is empty or invalid.");
        }

        return $locations;
    }

    /**
     * Reuse the matching row or create a new one.
     *
     * @param  Collection<int, Model>  $candidates
     * @param  array{en: string, bn: string}  $names
     * @param  Closure(): Model  $create
     */
    private function resolveLocation(Collection $candidates, array $names, Closure $create): Model
    {
        $match = $this->match($candidates, $names['en'], $names['bn']);

        if ($match instanceof Model) {
            $this->syncNames($match, $names['en'], $names['bn']);

            // A row can only represent one location, so it is not available
            // to match another entry later in the same run.
            $candidates->splice($candidates->search($match), 1);

            return $match;
        }

        return $create();
    }

    /**
     * Find an existing row with the same name in either language.
     *
     * @param  Collection<int, Model>  $candidates
     */
    private function match(Collection $candidates, string $nameEn, string $nameBn): ?Model
    {
        $english = $this->normalize($nameEn);
        $bangla = $this->normalize($nameBn);

        $byBangla = $candidates->first(
            fn (Model $candidate): bool => $this->normalize($candidate->name_bn) === $bangla,
        );

        if ($byBangla instanceof Model) {
            return $byBangla;
        }

        $byEnglish = $candidates->first(
            fn (Model $candidate): bool => $this->normalize($candidate->name_en) === $english,
        );

        if ($byEnglish instanceof Model) {
            return $byEnglish;
        }

        $best = null;
        $bestScore = 0.0;

        foreach ($candidates as $candidate) {
            $score = max(
                $this->similarity($english, $this->normalize($candidate->name_en)),
                $this->similarity($bangla, $this->normalize($candidate->name_bn)),
            );

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        }

        return $bestScore >= self::MATCH_THRESHOLD ? $best : null;
    }

    /**
     * Rewrite a matched row with the canonical dataset spelling.
     */
    private function syncNames(Model $model, string $nameEn, string $nameBn): void
    {
        $attributes = [];

        if ($model->name_en !== $nameEn) {
            $attributes['name_en'] = $nameEn;
        }

        if ($model->name_bn !== $nameBn) {
            $attributes['name_bn'] = $nameBn;
        }

        if ($attributes !== []) {
            $model->update($attributes);
        }
    }

    /**
     * Compare names ignoring case, spacing and punctuation.
     */
    private function normalize(?string $value): string
    {
        return (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower((string) $value));
    }

    /**
     * Ratio between two normalized names (0 = different, 1 = identical).
     */
    private function similarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }

        if ($a === $b) {
            return 1.0;
        }

        $length = max(strlen($a), strlen($b));

        return max(0.0, 1.0 - (levenshtein($a, $b) / $length));
    }

    /**
     * Delete rows that are not part of the dataset anymore.
     *
     * @param  Builder<Model>  $query
     */
    private function prune($query, string $level): void
    {
        $ids = array_keys($this->matched[$level]);

        $deleted = $ids === []
            ? $query->delete()
            : $query->whereNotIn('id', $ids)->delete();

        if ($deleted > 0) {
            $this->command?->warn("Removed {$deleted} obsolete {$level} row(s).");
        }
    }
}
