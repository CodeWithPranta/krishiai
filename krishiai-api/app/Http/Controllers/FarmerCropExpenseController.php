<?php

namespace App\Http\Controllers;

use App\Http\Requests\FarmerCropExpenseRequest;
use App\Http\Resources\FarmerCropExpenseResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FarmerCropExpenseController extends Controller
{
    /**
     * Add an expense to one of the authenticated farmer's crops.
     */
    public function store(FarmerCropExpenseRequest $request, int $crop): JsonResponse
    {
        $crop = $request->user()->farmerCrops()->findOrFail($crop);

        $expense = $crop->expenses()->create($this->attributes($request));

        return (new FarmerCropExpenseResource($expense))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update an expense recorded by the authenticated farmer.
     */
    public function update(FarmerCropExpenseRequest $request, int $expense): FarmerCropExpenseResource
    {
        $expense = $request->user()->farmerCropExpenses()->findOrFail($expense);

        $expense->update($this->attributes($request));

        return new FarmerCropExpenseResource($expense);
    }

    /**
     * Delete an expense recorded by the authenticated farmer.
     */
    public function destroy(Request $request, int $expense): Response
    {
        $request->user()->farmerCropExpenses()->findOrFail($expense)->delete();

        return response()->noContent();
    }

    /**
     * Validated expense attributes; an omitted cost counts as free.
     *
     * @return array<string, mixed>
     */
    private function attributes(FarmerCropExpenseRequest $request): array
    {
        return [...$request->validated(), 'cost' => $request->validated('cost') ?? 0];
    }
}
