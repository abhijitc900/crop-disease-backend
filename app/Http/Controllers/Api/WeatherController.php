<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class WeatherController extends Controller
{
    public function __invoke(Request $request, WeatherService $weather): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lon' => ['nullable', 'numeric', 'between:-180,180'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $latitude = isset($validated['lat']) ? (float) $validated['lat'] : null;
        $longitude = isset($validated['lon']) ? (float) $validated['lon'] : null;

        if ($latitude === null || $longitude === null) {
            $latitude = null;
            $longitude = null;
        }

        try {
            $current = $weather->current($latitude, $longitude, $validated['city'] ?? null);

            return response()->json([
                'success' => true,
                'data' => $current,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 502);
        }
    }
}
