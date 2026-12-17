<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Farm;
use Throwable;

class WeatherAlertService
{
    public function __construct(private readonly WeatherService $weather) {}

    /**
     * Create or refresh today's weather alert for a farm when disease
     * conditions are favourable and the farmer opted in.
     */
    public function forFarm(Farm $farm): ?Alert
    {
        if ($farm->latitude === null || $farm->longitude === null) {
            return null;
        }

        $subscription = $farm->user
            ->alertSubscriptions()
            ->where('enabled', true)
            ->where(fn ($query) => $query->where('farm_id', $farm->id)->orWhereNull('farm_id'))
            ->get()
            ->first(fn ($sub) => $this->meetsThreshold($sub->risk_level, 'moderate'));

        if ($subscription === null) {
            return null;
        }

        try {
            $weather = $this->weather->current((float) $farm->latitude, (float) $farm->longitude);
        } catch (Throwable) {
            return null;
        }

        $risk = $weather['disease_risk'] ?? 'low';

        if ($risk === 'low') {
            return null;
        }

        $severity = $risk === 'high' ? 'high' : 'medium';
        $crop = $farm->plots()->value('crop');
        $cropText = $crop ? ucfirst($crop) : 'your crop';

        $title = $risk === 'high'
            ? "High disease risk for {$cropText}"
            : "Watch for disease on {$cropText}";

        $message = sprintf(
            '%s in %s: humidity %d%%, temperature %s C. Scout leaves and avoid overhead irrigation. %s',
            $weather['condition'],
            $farm->name,
            (int) $weather['humidity'],
            $weather['temperature_c'],
            $risk === 'high' ? 'Conditions strongly favour fungal disease.' : 'Conditions may favour disease spread.'
        );

        $alert = Alert::query()
            ->where('farm_id', $farm->id)
            ->where('type', 'weather')
            ->whereDate('created_at', today())
            ->first();

        if ($alert !== null) {
            $alert->update([
                'severity' => $severity,
                'title' => $title,
                'message' => $message,
                'data' => $weather,
            ]);

            return $alert;
        }

        return Alert::create([
            'user_id' => $farm->user_id,
            'farm_id' => $farm->id,
            'type' => 'weather',
            'severity' => $severity,
            'title' => $title,
            'message' => $message,
            'data' => $weather,
            'expires_at' => now()->addDay(),
        ]);
    }

    private function meetsThreshold(string $configured, string $risk): bool
    {
        $levels = ['low' => 0, 'moderate' => 1, 'medium' => 1, 'high' => 2];

        return ($levels[$configured] ?? 0) <= ($levels[$risk] ?? 0);
    }
}
