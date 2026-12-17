<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Services\PlanLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FarmController extends Controller
{
    public function __construct(private readonly PlanLimitService $limits) {}

    public function index(Request $request): JsonResponse
    {
        $farms = $request->user()->farms()
            ->withCount(['plots', 'predictions'])
            ->latest()
            ->get();

        return response()->json(['success' => true, 'data' => $farms]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->limits->ensureCanAddFarm($request->user());
        $validated = $this->validateFarm($request);
        $farm = $request->user()->farms()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Farm added.',
            'data' => $farm,
        ], 201);
    }

    public function show(Request $request, Farm $farm): JsonResponse
    {
        $this->authorizeFarm($request, $farm);

        $farm->load([
            'plots' => fn ($query) => $query->withCount('predictions')->latest(),
            'predictions' => fn ($query) => $query->latest()->limit(10),
        ]);

        return response()->json(['success' => true, 'data' => $farm]);
    }

    public function update(Request $request, Farm $farm): JsonResponse
    {
        $this->authorizeFarm($request, $farm);
        $farm->update($this->validateFarm($request, true));

        return response()->json(['success' => true, 'message' => 'Farm updated.', 'data' => $farm->fresh()]);
    }

    public function destroy(Request $request, Farm $farm): JsonResponse
    {
        $this->authorizeFarm($request, $farm);
        $farm->delete();

        return response()->json(['success' => true, 'message' => 'Farm removed.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateFarm(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:120'],
            'village' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'total_area' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'area_unit' => ['nullable', 'string', 'in:acre,hectare,bigha,guntha,sqft'],
            'soil_type' => ['nullable', 'string', 'max:60'],
            'irrigation_type' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function authorizeFarm(Request $request, Farm $farm): void
    {
        abort_unless((int) $farm->user_id === (int) $request->user()->id, 403, 'You do not have access to this farm.');
    }
}
