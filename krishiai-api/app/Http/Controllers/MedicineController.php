<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListMedicinesRequest;
use App\Http\Resources\MedicineResource;
use App\Models\Medicine;
use Dedoc\Scramble\Attributes\PathParameter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MedicineController extends Controller
{
    /**
     * Show a single medicine, seed variety or organic remedy.
     */
    #[PathParameter('medicine', 'Medicine slug (legacy numeric ids also work).', type: 'string', example: 'score-250-ec')]
    public function show(Medicine $medicine): MedicineResource
    {
        return new MedicineResource($medicine);
    }

    /**
     * Public medicine, seed and organic remedy search.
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
}
