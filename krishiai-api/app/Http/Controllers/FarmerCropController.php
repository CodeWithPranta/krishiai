<?php

namespace App\Http\Controllers;

use App\CropStatus;
use App\Http\Requests\FarmerCropRequest;
use App\Http\Resources\FarmerCropResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FarmerCropController extends Controller
{
    /**
     * List the authenticated farmer's crops with their expense and sales totals.
     *
     * A `year` narrows the listed crops and every total to that calendar year.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'year' => ['sometimes', 'integer', 'min:1900', 'max:2100'],
        ]);

        $year = isset($validated['year']) ? (int) $validated['year'] : null;

        $crops = $this->cropQuery($request)
            ->when($year !== null, fn (Builder $query) => $query->inYear($year))
            ->withLedgerTotals($year)
            ->orderByDesc('planting_date')
            ->latest()
            ->get();

        $totalExpenses = round($crops->sum('total_expenses'), 2);
        $totalSales = round($crops->sum('total_sales'), 2);

        return FarmerCropResource::collection($crops)->additional([
            'summary' => [
                'year' => $year,
                'total_expenses' => $totalExpenses,
                'total_sales' => $totalSales,
                'profit' => round($totalSales - $totalExpenses, 2),
            ],
            'years' => $this->ledgerYears($request->user()),
        ]);
    }

    /**
     * Add a crop to the authenticated farmer's ledger.
     */
    public function store(FarmerCropRequest $request): JsonResponse
    {
        $crop = $request->user()->farmerCrops()->create([
            ...$this->cropAttributes($request),
            'status' => $request->validated('status', CropStatus::Active),
        ]);

        return (new FarmerCropResource($crop))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show one of the farmer's crops with its expenses and sales.
     */
    public function show(Request $request, int $crop): FarmerCropResource
    {
        $crop = $this->cropQuery($request)
            ->with([
                'expenses' => fn ($expenses) => $expenses->orderByDesc('expense_date')->latest(),
                'sales' => fn ($sales) => $sales->orderByDesc('sale_date')->latest(),
            ])
            ->findOrFail($crop);

        return new FarmerCropResource($crop);
    }

    /**
     * Update a crop owned by the authenticated farmer.
     */
    public function update(FarmerCropRequest $request, int $crop): FarmerCropResource
    {
        $crop = $this->cropQuery($request)->findOrFail($crop);

        $crop->update($this->cropAttributes($request));

        return new FarmerCropResource($this->cropQuery($request)->findOrFail($crop->id));
    }

    /**
     * Delete a crop owned by the authenticated farmer, with its ledger.
     */
    public function destroy(Request $request, int $crop): Response
    {
        $this->cropQuery($request)->findOrFail($crop)->delete();

        return response()->noContent();
    }

    /**
     * The farmer's crops with their lifetime ledger totals.
     */
    private function cropQuery(Request $request): HasMany
    {
        return $request->user()->farmerCrops()->withLedgerTotals();
    }

    /**
     * Validated crop attributes; clearing the land area clears its unit too.
     *
     * @return array<string, mixed>
     */
    private function cropAttributes(FarmerCropRequest $request): array
    {
        $attributes = $request->validated();

        if (array_key_exists('land_area', $attributes) && $attributes['land_area'] === null) {
            $attributes['land_area_unit'] = null;
        }

        return $attributes;
    }

    /**
     * Every year the farmer planted a crop or wrote a ledger entry, newest first.
     *
     * @return array<int, int>
     */
    private function ledgerYears(User $user): array
    {
        $dates = [
            ...$user->farmerCrops()->whereNotNull('planting_date')->pluck('planting_date'),
            ...$user->farmerCropExpenses()->pluck('expense_date'),
            ...$user->farmerCropSales()->pluck('sale_date'),
        ];

        return collect($dates)
            ->map(fn (string $date): int => (int) substr($date, 0, 4))
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }
}
