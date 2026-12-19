<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportMedicinesRequest;
use App\Http\Requests\Admin\MedicineRequest;
use App\Http\Requests\ListMedicinesRequest;
use App\Http\Resources\MedicineResource;
use App\MedicineCategory;
use App\Models\Medicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class MedicineController extends Controller
{
    /**
     * CSV columns required for a bulk import.
     *
     * @var array<int, string>
     */
    private const REQUIRED_CSV_COLUMNS = [
        'brand_name',
        'generic_name',
        'company_name',
        'category',
        'target_crops',
        'target_diseases',
        'dosage_bn',
        'dosage_en',
    ];

    /**
     * List medicines for the admin panel.
     */
    public function index(ListMedicinesRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $medicines = Medicine::query()
            ->when(
                filled($filters['search'] ?? null),
                fn ($query) => $query->where(function ($query) use ($filters): void {
                    $like = '%'.$filters['search'].'%';

                    $query->where('brand_name', 'like', $like)
                        ->orWhere('generic_name', 'like', $like)
                        ->orWhere('variety', 'like', $like)
                        ->orWhere('company_name', 'like', $like)
                        ->orWhere('target_crops', 'like', $like)
                        ->orWhere('target_diseases', 'like', $like);
                }),
            )
            ->when(
                filled($filters['category'] ?? null),
                fn ($query) => $query->where('category', $filters['category']),
            )
            ->when(
                isset($filters['is_organic']),
                fn ($query) => $query->where('is_organic', (bool) $filters['is_organic']),
            )
            ->when(
                isset($filters['is_featured']),
                fn ($query) => $query->where('is_featured', (bool) $filters['is_featured']),
            )
            ->orderByDesc('is_featured')
            ->orderBy('brand_name')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return MedicineResource::collection($medicines);
    }

    /**
     * Create a medicine.
     */
    public function store(MedicineRequest $request): JsonResponse
    {
        $medicine = Medicine::create($request->validated());

        return (new MedicineResource($medicine))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update a medicine.
     */
    public function update(MedicineRequest $request, Medicine $medicine): MedicineResource
    {
        $medicine->update($request->validated());

        return new MedicineResource($medicine->refresh());
    }

    /**
     * Delete a medicine.
     */
    public function destroy(Medicine $medicine): Response
    {
        $medicine->delete();

        return response()->noContent();
    }

    /**
     * Bulk import medicines from an uploaded CSV file.
     */
    public function importCsv(ImportMedicinesRequest $request): JsonResponse
    {
        $handle = fopen($request->file('file')->getRealPath(), 'r');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'The CSV file could not be read.']);
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);

            throw ValidationException::withMessages(['file' => 'The CSV file is empty.']);
        }

        $header = array_map(
            fn (mixed $column): string => trim(str_replace("\u{FEFF}", '', (string) $column)),
            $header,
        );

        $missing = array_values(array_diff(self::REQUIRED_CSV_COLUMNS, $header));

        if ($missing !== []) {
            fclose($handle);

            throw ValidationException::withMessages([
                'file' => 'Missing required CSV columns: '.implode(', ', $missing).'.',
            ]);
        }

        $imported = 0;
        $errors = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if (count($row) !== count($header)) {
                $errors[] = 'Row '.$rowNumber.': expected '.count($header).' columns, got '.count($row).'.';

                continue;
            }

            $data = array_combine($header, $row);

            if ($data === false) {
                $errors[] = 'Row '.$rowNumber.': the row could not be mapped to the header.';

                continue;
            }

            $category = MedicineCategory::tryFrom(trim((string) ($data['category'] ?? '')));

            if ($category === null) {
                $errors[] = 'Row '.$rowNumber.': invalid category ['.$data['category'].'].';

                continue;
            }

            $requiredValues = [
                $data['brand_name'] ?? null,
                $data['generic_name'] ?? null,
                $data['company_name'] ?? null,
                $data['target_crops'] ?? null,
                $data['target_diseases'] ?? null,
                $data['dosage_bn'] ?? null,
                $data['dosage_en'] ?? null,
            ];

            if (in_array(true, array_map(fn (mixed $value): bool => blank($value), $requiredValues), true)) {
                $errors[] = 'Row '.$rowNumber.': one or more required medicine fields are empty.';

                continue;
            }

            Medicine::create([
                'brand_name' => trim((string) $data['brand_name']),
                'generic_name' => trim((string) $data['generic_name']),
                'variety' => filled($data['variety'] ?? null) ? trim((string) $data['variety']) : null,
                'company_name' => trim((string) $data['company_name']),
                'origin' => filled($data['origin'] ?? null) ? trim((string) $data['origin']) : null,
                'category' => $category,
                'target_crops' => trim((string) $data['target_crops']),
                'target_diseases' => trim((string) $data['target_diseases']),
                'dosage_bn' => trim((string) $data['dosage_bn']),
                'dosage_en' => trim((string) $data['dosage_en']),
                'application_method_bn' => filled($data['application_method_bn'] ?? null)
                    ? trim((string) $data['application_method_bn'])
                    : null,
                'application_method_en' => filled($data['application_method_en'] ?? null)
                    ? trim((string) $data['application_method_en'])
                    : null,
                'features_bn' => filled($data['features_bn'] ?? null) ? trim((string) $data['features_bn']) : null,
                'features_en' => filled($data['features_en'] ?? null) ? trim((string) $data['features_en']) : null,
                'is_organic' => filter_var($data['is_organic'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'is_featured' => filter_var($data['is_featured'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ]);

            $imported++;
        }

        fclose($handle);

        return response()->json([
            'data' => [
                'imported' => $imported,
                'error_count' => count($errors),
                'errors' => array_slice($errors, 0, 50),
            ],
        ]);
    }
}
