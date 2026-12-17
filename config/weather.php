<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Weather provider
    |--------------------------------------------------------------------------
    |
    | Open-Meteo is free and does not require an API key. Requests are made
    | from Laravel so the browser never talks to a third party directly.
    |
    */

    'forecast_url' => env('WEATHER_FORECAST_URL', 'https://api.open-meteo.com/v1/forecast'),

    'geocoding_url' => env('WEATHER_GEOCODING_URL', 'https://geocoding-api.open-meteo.com/v1/search'),

    'cache_ttl' => (int) env('WEATHER_CACHE_TTL', 600),

    'timeout' => (int) env('WEATHER_TIMEOUT', 8),

    'default_city' => env('WEATHER_DEFAULT_CITY', 'Pune'),

    'default_latitude' => (float) env('WEATHER_DEFAULT_LATITUDE', 18.5204),

    'default_longitude' => (float) env('WEATHER_DEFAULT_LONGITUDE', 73.8567),

];
