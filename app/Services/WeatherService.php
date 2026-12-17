<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WeatherService
{
    /**
     * Return current weather for coordinates, a city name, or the configured default.
     *
     * @return array<string, mixed>
     */
    public function current(?float $latitude = null, ?float $longitude = null, ?string $city = null): array
    {
        $city = $city !== null ? trim($city) : null;

        if ($latitude === null || $longitude === null) {
            if ($city !== null && $city !== '') {
                [$latitude, $longitude, $city] = $this->geocode($city);
            } else {
                $latitude = (float) config('weather.default_latitude');
                $longitude = (float) config('weather.default_longitude');
                $city = (string) config('weather.default_city');
            }
        }

        $cacheKey = sprintf('weather:%.4f:%.4f', $latitude, $longitude);

        return Cache::remember($cacheKey, (int) config('weather.cache_ttl', 600), function () use ($latitude, $longitude, $city) {
            $response = Http::timeout((int) config('weather.timeout', 8))
                ->retry(2, 250)
                ->acceptJson()
                ->get((string) config('weather.forecast_url'), [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,precipitation,weather_code,wind_speed_10m,is_day',
                    'timezone' => 'auto',
                ]);

            if (! $response->successful()) {
                throw new RuntimeException('Weather service returned HTTP '.$response->status().'.');
            }

            $payload = $response->json();
            $current = $payload['current'] ?? null;

            if (! is_array($current)) {
                throw new RuntimeException('Weather service returned an unexpected response.');
            }

            $temperature = (float) ($current['temperature_2m'] ?? 0.0);
            $humidity = (float) ($current['relative_humidity_2m'] ?? 0.0);
            $weatherCode = (int) ($current['weather_code'] ?? 0);

            return [
                'location' => $city ?: 'Current location',
                'location_source' => $city ? 'city' : 'gps',
                'latitude' => round((float) ($payload['latitude'] ?? $latitude), 4),
                'longitude' => round((float) ($payload['longitude'] ?? $longitude), 4),
                'temperature_c' => round($temperature, 1),
                'feels_like_c' => round((float) ($current['apparent_temperature'] ?? $temperature), 1),
                'humidity' => round($humidity, 0),
                'wind_kmh' => round((float) ($current['wind_speed_10m'] ?? 0.0), 1),
                'precipitation_mm' => round((float) ($current['precipitation'] ?? 0.0), 2),
                'weather_code' => $weatherCode,
                'condition' => $this->condition($weatherCode),
                'is_day' => (bool) ($current['is_day'] ?? true),
                'observed_at' => $current['time'] ?? now()->toIso8601String(),
                'disease_risk' => $this->diseaseRisk($temperature, $humidity),
                'source' => 'Open-Meteo',
            ];
        });
    }

    /**
     * @return array{0: float, 1: float, 2: string}
     */
    private function geocode(string $city): array
    {
        $cacheKey = 'weather:geo:'.mb_strtolower($city);

        return Cache::remember($cacheKey, 86400, function () use ($city) {
            $response = Http::timeout((int) config('weather.timeout', 8))
                ->retry(2, 250)
                ->acceptJson()
                ->get((string) config('weather.geocoding_url'), [
                    'name' => $city,
                    'count' => 1,
                    'language' => 'en',
                    'format' => 'json',
                ]);

            if (! $response->successful()) {
                throw new RuntimeException('Could not look up that city right now.');
            }

            $result = $response->json('results.0');

            if (! is_array($result)) {
                throw new RuntimeException('City not found. Try a nearby larger town.');
            }

            return [
                (float) $result['latitude'],
                (float) $result['longitude'],
                (string) ($result['name'] ?? $city),
            ];
        });
    }

    private function condition(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear sky',
            in_array($code, [1, 2], true) => 'Mainly clear',
            $code === 3 => 'Overcast',
            in_array($code, [45, 48], true) => 'Fog',
            in_array($code, [51, 53, 55, 56, 57], true) => 'Drizzle',
            in_array($code, [61, 63, 65, 66, 67], true) => 'Rain',
            in_array($code, [71, 73, 75, 77], true) => 'Snow',
            in_array($code, [80, 81, 82], true) => 'Rain showers',
            in_array($code, [85, 86], true) => 'Snow showers',
            in_array($code, [95, 96, 99], true) => 'Thunderstorm',
            default => 'Unknown conditions',
        };
    }

    private function diseaseRisk(float $temperature, float $humidity): string
    {
        if ($humidity >= 80 && $temperature >= 15 && $temperature <= 30) {
            return 'high';
        }

        if ($humidity >= 65) {
            return 'moderate';
        }

        return 'low';
    }
}
