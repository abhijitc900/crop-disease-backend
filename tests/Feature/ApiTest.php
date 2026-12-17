<?php

namespace Tests\Feature;

use App\Models\Prediction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_success(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Crop Disease API is running',
            ]);
    }

    public function test_model_status_reports_classes_and_all_locales(): void
    {
        $this->getJson('/api/model-status')
            ->assertOk()
            ->assertJsonPath('classes', 38)
            ->assertJsonPath('supported_locales.0', 'en')
            ->assertJsonCount(13, 'supported_locales');
    }

    public function test_locales_endpoint_returns_names_and_rtl_metadata(): void
    {
        $this->getJson('/api/locales')
            ->assertOk()
            ->assertJsonPath('data.default', 'en')
            ->assertJsonPath('data.rtl.0', 'ur')
            ->assertJsonStructure([
                'data' => ['default', 'supported', 'names', 'rtl'],
            ]);
    }

    public function test_diagnostics_reports_runtime_and_model_paths(): void
    {
        $this->getJson('/api/diagnostics')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'php_version',
                    'laravel_version',
                    'ffi' => ['loaded', 'setting', 'usable'],
                    'gd',
                    'model' => ['ready', 'graph', 'weights', 'classes_file'],
                    'storage',
                    'database',
                    'locales',
                ],
            ]);
    }

    public function test_predictions_are_localized_with_query_parameter(): void
    {
        $this->createPrediction();

        $this->getJson('/api/predictions?lang=hi')
            ->assertOk()
            ->assertJsonPath('data.data.0.crop', 'टमाटर')
            ->assertJsonPath('data.data.0.disease', 'पछेती झुलसा')
            ->assertJsonPath('data.data.0.status_label', 'संभावित रोग मिला');
    }

    public function test_predictions_are_localized_with_accept_language_header(): void
    {
        $this->createPrediction();

        $this->withHeader('Accept-Language', 'ml')
            ->getJson('/api/predictions')
            ->assertOk()
            ->assertJsonPath('data.data.0.crop', 'തക്കാളി');
    }

    public function test_unknown_locale_falls_back_to_english(): void
    {
        $this->createPrediction();

        $this->getJson('/api/predictions?lang=xx')
            ->assertOk()
            ->assertJsonPath('data.data.0.crop', 'Tomato')
            ->assertJsonPath('data.data.0.disease', 'Late Blight');
    }

    public function test_legacy_inconclusive_status_uses_the_low_confidence_label(): void
    {
        $this->createPrediction(['status' => 'inconclusive']);

        $this->getJson('/api/predictions?lang=en')
            ->assertOk()
            ->assertJsonPath('data.data.0.status_label', 'Low confidence — possible result');
    }

    public function test_prediction_detail_localizes_stored_top_predictions(): void
    {
        $prediction = $this->createPrediction([
            'top_predictions' => [[
                'class' => 'Tomato___Late_blight',
                'crop' => 'Tomato',
                'disease' => 'Late Blight',
                'confidence' => 71.2,
            ]],
        ]);

        $this->getJson('/api/predictions/'.$prediction->id.'?lang=hi')
            ->assertOk()
            ->assertJsonPath('data.top_predictions.0.crop', 'टमाटर')
            ->assertJsonPath('data.top_predictions.0.disease', 'पछेती झुलसा');
    }

    public function test_weather_endpoint_returns_current_conditions(): void
    {
        Http::fake([
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'latitude' => 18.53,
                'longitude' => 73.87,
                'current' => [
                    'time' => '2026-11-13T12:00',
                    'temperature_2m' => 27.5,
                    'relative_humidity_2m' => 82,
                    'apparent_temperature' => 29.1,
                    'precipitation' => 0.2,
                    'weather_code' => 61,
                    'wind_speed_10m' => 9.4,
                    'is_day' => 1,
                ],
            ], 200),
        ]);

        $this->getJson('/api/weather?lat=18.53&lon=73.87')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.temperature_c', 27.5)
            ->assertJsonPath('data.humidity', 82)
            ->assertJsonPath('data.condition', 'Rain')
            ->assertJsonPath('data.disease_risk', 'high')
            ->assertJsonPath('data.location_source', 'gps');
    }

    public function test_weather_city_lookup_returns_the_resolved_city(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/v1/search*' => Http::response([
                'results' => [[
                    'latitude' => 19.0861,
                    'longitude' => 72.8529,
                    'name' => 'Mumbai',
                ]],
            ], 200),
            'api.open-meteo.com/v1/forecast*' => Http::response([
                'latitude' => 19.0861,
                'longitude' => 72.8529,
                'current' => [
                    'time' => '2026-11-13T12:00',
                    'temperature_2m' => 34.3,
                    'relative_humidity_2m' => 24,
                    'apparent_temperature' => 35.7,
                    'precipitation' => 0,
                    'weather_code' => 0,
                    'wind_speed_10m' => 2.3,
                    'is_day' => 1,
                ],
            ], 200),
        ]);

        $this->getJson('/api/weather?city=Mumbai')
            ->assertOk()
            ->assertJsonPath('data.location', 'Mumbai')
            ->assertJsonPath('data.location_source', 'city')
            ->assertJsonPath('data.condition', 'Clear sky');
    }

    public function test_weather_rejects_invalid_coordinates(): void
    {
        $this->getJson('/api/weather?lat=999&lon=73')
            ->assertStatus(422)
            ->assertJsonValidationErrors('lat');
    }

    public function test_predict_requires_an_image(): void
    {
        $this->postJson('/api/predict')
            ->assertStatus(422)
            ->assertJsonValidationErrors('image');
    }

    public function test_predict_rejects_a_non_image_upload(): void
    {
        $this->post('/api/predict', [
            'image' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('image');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPrediction(array $overrides = []): Prediction
    {
        return Prediction::create(array_merge([
            'image_path' => 'predictions/test.jpg',
            'predicted_class' => 'Tomato___Late_blight',
            'crop_name' => 'Tomato',
            'disease_name' => 'Late Blight',
            'confidence' => 71.2,
            'status' => 'disease_detected',
            'top_predictions' => [],
        ], $overrides));
    }
}
