<?php

namespace App\Console\Commands;

use App\Models\Farm;
use App\Services\WeatherAlertService;
use Illuminate\Console\Command;

class GenerateWeatherAlerts extends Command
{
    protected $signature = 'alerts:weather';

    protected $description = 'Generate weather-based disease alerts for opted-in farms';

    public function handle(WeatherAlertService $alerts): int
    {
        $created = 0;
        $checked = 0;

        Farm::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereHas('user.alertSubscriptions', fn ($query) => $query->where('enabled', true))
            ->with('user')
            ->chunkById(100, function ($farms) use ($alerts, &$created, &$checked) {
                foreach ($farms as $farm) {
                    $checked++;
                    if ($alerts->forFarm($farm) !== null) {
                        $created++;
                    }
                }
            });

        $this->info("Checked {$checked} farms, generated or refreshed {$created} weather alerts.");

        return self::SUCCESS;
    }
}
