<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Prediction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OutbreakController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'crop' => ['nullable', 'string', 'max:80'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lon' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'min:1', 'max:500'],
        ]);

        $days = (int) ($validated['days'] ?? 30);
        $query = Prediction::query()
            ->where('status', 'disease_detected')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('created_at', '>=', now()->subDays($days));

        if (! empty($validated['crop'])) {
            $query->where('crop_name', 'like', '%'.$validated['crop'].'%');
        }

        $outbreaks = $query->get()
            ->groupBy(fn (Prediction $p) => implode('|', [
                $p->crop_name ?: 'unknown',
                $p->disease_name ?: $p->predicted_class,
                round((float) $p->latitude, 2),
                round((float) $p->longitude, 2),
            ]))
            ->map(function ($rows) {
                $first = $rows->first();
                $count = $rows->count();
                $severity = $count >= 5 ? 'high' : ($count >= 3 ? 'medium' : 'low');

                return [
                    'crop' => $first->crop_name,
                    'disease' => $first->disease_name ?: $first->predicted_class,
                    'latitude' => round((float) $first->latitude, 2),
                    'longitude' => round((float) $first->longitude, 2),
                    'cases' => $count,
                    'severity' => $severity,
                    'latest_at' => $rows->max('created_at'),
                ];
            })
            ->values();

        if (isset($validated['lat'], $validated['lon'])) {
            $lat = (float) $validated['lat'];
            $lon = (float) $validated['lon'];
            $radius = (float) ($validated['radius_km'] ?? 100);

            $outbreaks = $outbreaks
                ->map(function (array $outbreak) use ($lat, $lon) {
                    $outbreak['distance_km'] = round($this->distanceKm($lat, $lon, $outbreak['latitude'], $outbreak['longitude']), 1);

                    return $outbreak;
                })
                ->filter(fn (array $outbreak) => $outbreak['distance_km'] <= $radius)
                ->sortBy('distance_km')
                ->values();
        } else {
            $outbreaks = $outbreaks->sortByDesc('cases')->values();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'period_days' => $days,
                'outbreaks' => $outbreaks,
                'geojson' => [
                    'type' => 'FeatureCollection',
                    'features' => $outbreaks->map(fn (array $outbreak) => [
                        'type' => 'Feature',
                        'geometry' => [
                            'type' => 'Point',
                            'coordinates' => [$outbreak['longitude'], $outbreak['latitude']],
                        ],
                        'properties' => [
                            'crop' => $outbreak['crop'],
                            'disease' => $outbreak['disease'],
                            'cases' => $outbreak['cases'],
                            'severity' => $outbreak['severity'],
                            'latest_at' => $outbreak['latest_at'],
                        ],
                    ])->values(),
                ],
            ],
        ]);
    }

    private function distanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earth = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
