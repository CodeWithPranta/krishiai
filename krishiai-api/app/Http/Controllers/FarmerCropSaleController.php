<?php

namespace App\Http\Controllers;

use App\Http\Requests\FarmerCropSaleRequest;
use App\Http\Resources\FarmerCropSaleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FarmerCropSaleController extends Controller
{
    /**
     * Record a sale of one of the authenticated farmer's crops.
     */
    public function store(FarmerCropSaleRequest $request, int $crop): JsonResponse
    {
        $crop = $request->user()->farmerCrops()->findOrFail($crop);

        $sale = $crop->sales()->create($this->attributes($request));

        return (new FarmerCropSaleResource($sale))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update a sale recorded by the authenticated farmer.
     */
    public function update(FarmerCropSaleRequest $request, int $sale): FarmerCropSaleResource
    {
        $sale = $request->user()->farmerCropSales()->findOrFail($sale);

        $sale->update($this->attributes($request));

        return new FarmerCropSaleResource($sale);
    }

    /**
     * Delete a sale recorded by the authenticated farmer.
     */
    public function destroy(Request $request, int $sale): Response
    {
        $request->user()->farmerCropSales()->findOrFail($sale)->delete();

        return response()->noContent();
    }

    /**
     * Validated sale attributes; without a quantity the unit says nothing.
     *
     * @return array<string, mixed>
     */
    private function attributes(FarmerCropSaleRequest $request): array
    {
        $attributes = $request->validated();

        if (($attributes['quantity'] ?? null) === null) {
            $attributes['unit'] = null;
        }

        return $attributes;
    }
}
