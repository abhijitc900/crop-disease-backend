<?php

namespace Tests\Feature;

use App\Models\AlertSubscription;
use App\Models\Farm;
use App\Models\Plan;
use App\Models\Prediction;
use App\Models\Subscription;
use App\Services\WeatherAlertService;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FarmPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_account_creates_a_farm_plot_and_trial(): void
    {
        $this->seed(PlanSeeder::class);

        $this->postJson('/api/auth/demo', ['locale' => 'hi'])
            ->assertCreated()
            ->assertJsonPath('data.user.locale', 'hi')
            ->assertJsonPath('data.user.counts.farms', 1)
            ->assertJsonPath('data.user.counts.plots', 1)
            ->assertJsonPath('data.user.subscription.code', 'free');
    }

    public function test_farmer_can_create_farm_plot_and_treatment_task(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $farm = $this->postJson('/api/farms', [
            'name' => 'North field',
            'village' => 'Shirur',
            'latitude' => 18.52,
            'longitude' => 73.85,
            'total_area' => 2.5,
        ])->assertCreated()->json('data');

        $plot = $this->postJson('/api/plots', [
            'farm_id' => $farm['id'],
            'name' => 'Tomato block',
            'crop' => 'tomato',
        ])->assertCreated()->json('data');

        $this->postJson('/api/tasks', [
            'title' => 'Scout for late blight',
            'type' => 'scouting',
            'due_date' => now()->addDay()->toDateString(),
            'plot_id' => $plot['id'],
        ])->assertCreated()->assertJsonPath('data.title', 'Scout for late blight');

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.plot.name', 'Tomato block');
    }

    public function test_treatment_plan_is_generated_from_a_disease_scan(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $prediction = $this->prediction($user, [
            'predicted_class' => 'Tomato___Late_blight',
            'crop_name' => 'tomato',
            'disease_name' => 'Late Blight',
            'status' => 'disease_detected',
        ]);

        $this->postJson('/api/tasks/from-prediction', ['prediction_id' => $prediction->id])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('treatment_tasks', 3);
        $this->assertDatabaseHas('treatment_tasks', ['prediction_id' => $prediction->id, 'type' => 'treatment']);
    }

    public function test_report_summary_counts_user_scans(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->prediction($user, ['status' => 'disease_detected', 'disease_name' => 'Late Blight']);
        $this->prediction($user, ['status' => 'healthy', 'disease_name' => 'Healthy']);

        $this->getJson('/api/reports/summary')
            ->assertOk()
            ->assertJsonPath('data.summary.scans', 2)
            ->assertJsonPath('data.summary.diseased', 1)
            ->assertJsonPath('data.summary.healthy', 1);
    }

    public function test_free_plan_blocks_extra_farms_until_upgraded(): void
    {
        $this->seed(PlanSeeder::class);
        $user = User::factory()->create();
        $free = Plan::where('code', 'free')->firstOrFail();

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $free->id,
            'status' => 'active',
            'provider' => 'demo',
            'starts_at' => now(),
            'ends_at' => now()->addDays(14),
        ]);

        Farm::create(['user_id' => $user->id, 'name' => 'First farm']);

        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/farms', ['name' => 'Second farm'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Your Free demo plan allows 1 farm(s). Upgrade your plan to add another farm.');

        $this->postJson('/api/subscription', ['plan_code' => 'kisan'])->assertCreated();

        $this->postJson('/api/farms', ['name' => 'Second farm'])->assertCreated();
    }

    public function test_demo_subscription_can_be_activated_and_cancelled(): void
    {
        $this->seed(PlanSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/subscription', ['plan_code' => 'kisan'])
            ->assertCreated()
            ->assertJsonPath('data.plan.code', 'kisan')
            ->assertJsonPath('data.status', 'active');

        $this->deleteJson('/api/subscription')
            ->assertOk()
            ->assertJsonPath('data.status', 'canceled');
    }

    public function test_image_endpoint_streams_existing_file_and_returns_404_when_missing(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        Storage::disk('public')->put('predictions/leaf.jpg', 'jpeg-bytes');

        $existing = $this->prediction($user, ['image_path' => 'predictions/leaf.jpg']);
        $missing = $this->prediction($user, ['image_path' => 'predictions/missing.jpg']);

        $this->get('/api/predictions/'.$existing->id.'/image')
            ->assertOk();

        $this->getJson('/api/predictions/'.$missing->id.'/image')
            ->assertNotFound();
    }

    public function test_prediction_history_is_scoped_to_the_authenticated_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->prediction($owner);
        $this->prediction($other, ['image_path' => 'predictions/other.jpg']);

        $this->actingAs($owner, 'sanctum');

        $this->getJson('/api/predictions')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $mine->id);

        $this->getJson('/api/predictions/'.$mine->id.'/image')->assertNotFound();
    }

    public function test_weather_alert_is_created_when_humidity_favours_disease(): void
    {
        Http::fake([
            '*' => Http::response([
                'latitude' => 18.52,
                'longitude' => 73.85,
                'current' => [
                    'time' => now()->toIso8601String(),
                    'temperature_2m' => 25,
                    'relative_humidity_2m' => 86,
                    'apparent_temperature' => 27,
                    'precipitation' => 0.4,
                    'weather_code' => 61,
                    'wind_speed_10m' => 8,
                    'is_day' => 1,
                ],
            ]),
        ]);

        $user = User::factory()->create();
        $farm = Farm::create([
            'user_id' => $user->id,
            'name' => 'Humid farm',
            'latitude' => 18.52,
            'longitude' => 73.85,
        ]);

        AlertSubscription::create([
            'user_id' => $user->id,
            'farm_id' => $farm->id,
            'risk_level' => 'medium',
            'channel' => 'in_app',
            'enabled' => true,
        ]);

        $alert = app(WeatherAlertService::class)->forFarm($farm);

        $this->assertNotNull($alert);
        $this->assertSame('high', $alert->severity);
        $this->assertDatabaseHas('alerts', ['farm_id' => $farm->id, 'type' => 'weather']);
    }

    public function test_outbreak_map_aggregates_geolocated_cases(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 3) as $index) {
            $this->prediction($user, [
                'status' => 'disease_detected',
                'disease_name' => 'Late Blight',
                'latitude' => 18.52,
                'longitude' => 73.85,
                'image_path' => 'predictions/'.$index.'.jpg',
            ]);
        }

        $this->getJson('/api/outbreaks?days=30')
            ->assertOk()
            ->assertJsonPath('data.outbreaks.0.cases', 3)
            ->assertJsonPath('data.outbreaks.0.severity', 'medium')
            ->assertJsonCount(1, 'data.geojson.features');
    }

    public function test_portal_endpoints_require_authentication(): void
    {
        $this->getJson('/api/farms')->assertUnauthorized();
        $this->getJson('/api/tasks')->assertUnauthorized();
        $this->getJson('/api/reports/summary')->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function prediction(User $user, array $overrides = []): Prediction
    {
        return Prediction::create(array_merge([
            'user_id' => $user->id,
            'image_path' => 'predictions/leaf.jpg',
            'predicted_class' => 'Tomato___Late_blight',
            'crop_name' => 'tomato',
            'disease_name' => 'Late Blight',
            'confidence' => 71.2,
            'status' => 'disease_detected',
            'top_predictions' => [],
            'analysis' => [],
        ], $overrides));
    }
}
