<?php

namespace App\Http\Controllers;

use App\Http\Resources\LocationResource;
use App\Models\District;
use App\Models\Division;
use App\Models\MarketplaceListing;
use App\Models\Union;
use App\Models\Upazila;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocationController extends Controller
{
    /**
     * List all divisions.
     */
    public function divisions(): AnonymousResourceCollection
    {
        return LocationResource::collection(
            Division::query()->orderBy('name_en')->get(),
        );
    }

    /**
     * List the districts of a division.
     */
    public function districts(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'division_id' => ['required', 'integer', 'exists:divisions,id'],
        ]);

        return LocationResource::collection(
            District::query()
                ->where('division_id', $validated['division_id'])
                ->orderBy('name_en')
                ->get(),
        );
    }

    /**
     * List the upazilas of a district.
     */
    public function upazilas(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'district_id' => ['required', 'integer', 'exists:districts,id'],
        ]);

        return LocationResource::collection(
            Upazila::query()
                ->where('district_id', $validated['district_id'])
                ->orderBy('name_en')
                ->get(),
        );
    }

    /**
     * List the unions of an upazila.
     */
    public function unions(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'upazila_id' => ['required', 'integer', 'exists:upazilas,id'],
        ]);

        return LocationResource::collection(
            Union::query()
                ->where('upazila_id', $validated['upazila_id'])
                ->orderBy('name_en')
                ->get(),
        );
    }

    /**
     * List villages that already appear in listings for a union.
     *
     * Bangladesh's administrative hierarchy stops at unions; villages are the
     * free-text tier and are therefore sourced from existing listings.
     */
    public function villages(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'union_id' => ['required', 'integer', 'exists:unions,id'],
            'q' => ['sometimes', 'string', 'max:100'],
        ]);

        $villages = MarketplaceListing::query()
            ->where('union_id', $validated['union_id'])
            ->whereNotNull('village')
            ->when(
                filled($validated['q'] ?? null),
                fn ($query) => $query->where('village', 'like', '%'.$validated['q'].'%'),
            )
            ->distinct()
            ->orderBy('village')
            ->pluck('village')
            ->values();

        return response()->json(['data' => $villages]);
    }
}
