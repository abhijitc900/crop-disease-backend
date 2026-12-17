<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Models\Plot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlotController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->plots()->with('farm')->withCount('predictions')->latest();

        if ($request->filled('farm_id')) {
            $query->where('farm_id', $request->integer('farm_id'));
        }

        return response()->json(['success' => true, 'data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePlot($request);
        $farm = Farm::findOrFail($validated['farm_id']);
        abort_unless((int) $farm->user_id === (int) $request->user()->id, 403, 'You do not have access to this farm.');

        $plot = $request->user()->plots()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Plot added.',
            'data' => $plot->load('farm'),
        ], 201);
    }

    public function show(Request $request, Plot $plot): JsonResponse
    {
        $this->authorizePlot($request, $plot);

        $plot->load([
            'farm',
            'predictions' => fn ($query) => $query->latest()->limit(10),
            'treatmentTasks' => fn ($query) => $query->orderBy('due_date'),
        ]);

        return response()->json(['success' => true, 'data' => $plot]);
    }

    public function update(Request $request, Plot $plot): JsonResponse
    {
        $this->authorizePlot($request, $plot);
        $validated = $this->validatePlot($request, true);

        if (isset($validated['farm_id'])) {
            $farm = Farm::findOrFail($validated['farm_id']);
            abort_unless((int) $farm->user_id === (int) $request->user()->id, 403, 'You do not have access to this farm.');
        }

        $plot->update($validated);

        return response()->json(['success' => true, 'message' => 'Plot updated.', 'data' => $plot->fresh()->load('farm')]);
    }

    public function destroy(Request $request, Plot $plot): JsonResponse
    {
        $this->authorizePlot($request, $plot);
        $plot->delete();

        return response()->json(['success' => true, 'message' => 'Plot removed.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePlot(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'farm_id' => [$required, 'integer', 'exists:farms,id'],
            'name' => [$required, 'string', 'max:120'],
            'crop' => [$required, 'string', 'max:80'],
            'variety' => ['nullable', 'string', 'max:80'],
            'area' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'area_unit' => ['nullable', 'string', 'in:acre,hectare,bigha,guntha,sqft'],
            'planting_date' => ['nullable', 'date'],
            'expected_harvest_date' => ['nullable', 'date', 'after_or_equal:planting_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function authorizePlot(Request $request, Plot $plot): void
    {
        abort_unless((int) $plot->user_id === (int) $request->user()->id, 403, 'You do not have access to this plot.');
    }
}
