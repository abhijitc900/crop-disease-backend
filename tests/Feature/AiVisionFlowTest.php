<?php

namespace Tests\Feature;

use App\Models\Prediction;
use App\Services\AI\DiseasePredictionService;
use App\Services\AI\ResultTranslator;
use App\Services\AI\VisionClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiVisionFlowTest extends TestCase
{
    use RefreshDatabase;

    private const CLASSES = [
        'Tomato___Early_blight',
        'Tomato___Late_blight',
        'Tomato___healthy',
        'Soybean___healthy',
        'Potato___Late_blight',
    ];

    public function test_a_non_leaf_photo_is_rejected_with_the_subject(): void
    {
        $analysis = $this->service()->decide($this->cnn([0.1, 0.8, 0.05, 0.03, 0.02]), $this->vision([
            'image_type' => 'not_plant',
            'confidence' => 0.97,
            'subject' => 'a screenshot of a web page',
            'crop' => 'other',
        ]));

        $this->assertSame('no_leaf', $analysis['status']);
        $this->assertNull($analysis['primary']['class']);

        $result = $this->service()->present($analysis);

        $this->assertSame('no_leaf', $result['status']);
        $this->assertStringContainsString('not a plant leaf picture', $result['message']);
        $this->assertStringContainsString('a screenshot of a web page', $result['subject_label']);
    }

    public function test_an_unsupported_crop_uses_the_ai_opinion_not_the_model_class(): void
    {
        $analysis = $this->service()->decide($this->cnn([0.1, 0.8, 0.05, 0.03, 0.02]), $this->vision([
            'image_type' => 'plant_leaf',
            'crop' => 'other',
            'crop_name' => 'Bean',
            'health' => 'diseased',
            'candidates' => [['class' => null, 'name' => 'Angular leaf spot', 'likelihood' => 0.7]],
        ]));

        $this->assertSame('unsupported_crop', $analysis['status']);
        $this->assertNull($analysis['primary']['class']);
        $this->assertSame('vision', $analysis['primary']['source']);
    }

    public function test_agreeing_model_and_ai_give_a_confident_disease_result(): void
    {
        $analysis = $this->service()->decide($this->cnn([0.05, 0.85, 0.03, 0.04, 0.03]), $this->vision([
            'image_type' => 'plant_leaf',
            'crop' => 'Tomato',
            'health' => 'diseased',
            'candidates' => [['class' => 'Tomato___Late_blight', 'name' => 'Late blight', 'likelihood' => 0.8]],
        ]));

        $this->assertSame('disease_detected', $analysis['status']);
        $this->assertTrue($analysis['agreement']);
        $this->assertSame('Tomato___Late_blight', $analysis['primary']['class']);
    }

    public function test_disagreement_is_reported_as_low_confidence(): void
    {
        $analysis = $this->service()->decide($this->cnn([0.05, 0.85, 0.03, 0.04, 0.03]), $this->vision([
            'image_type' => 'plant_leaf',
            'crop' => 'Tomato',
            'health' => 'diseased',
            'candidates' => [['class' => 'Tomato___Early_blight', 'name' => 'Early blight', 'likelihood' => 0.6]],
        ]));

        $this->assertSame('low_confidence', $analysis['status']);
        $this->assertFalse($analysis['agreement']);
    }

    public function test_a_strong_gemini_opinion_overrides_a_wrong_local_prediction(): void
    {
        $analysis = $this->service()->decide($this->cnn([0.05, 0.85, 0.03, 0.04, 0.03]), $this->vision([
            'image_type' => 'plant_leaf',
            'confidence' => 0.95,
            'crop' => 'Tomato',
            'health' => 'diseased',
            'candidates' => [['class' => 'Tomato___Early_blight', 'name' => 'Early blight', 'likelihood' => 0.86]],
        ]));

        $this->assertSame('disease_detected', $analysis['status']);
        $this->assertSame('vision', $analysis['primary']['source']);
        $this->assertSame('Tomato___Early_blight', $analysis['primary']['class']);
        $this->assertSame('Tomato___Early_blight', $analysis['top'][0]['class']);
    }

    public function test_a_blank_screenshot_is_rejected_without_vision(): void
    {
        $cnn = $this->cnn([0.2, 0.2, 0.2, 0.2, 0.2]);
        $cnn['meta'] = [
            'mode' => 'leaf_crop',
            'leaf_detected' => false,
            'leaf_ratio' => 0.0,
            'white_ratio' => 0.82,
            'mean_saturation' => 0.03,
            'quality' => ['good'],
        ];

        $analysis = $this->service()->decide($cnn, ['state' => 'disabled', 'result' => null]);
        $result = $this->service()->present($analysis);

        $this->assertSame('no_leaf', $analysis['status']);
        $this->assertSame('no_leaf', $result['status']);
        $this->assertSame('No leaf detected', $result['disease']);
        $this->assertStringContainsString('not a plant leaf picture', $result['message']);
    }

    public function test_single_class_crop_does_not_fake_a_hundred_percent_healthy(): void
    {
        // The model puts almost nothing on Soybean; renormalising would give a fake 100%.
        $analysis = $this->service()->decide($this->cnn([0.05, 0.85, 0.03, 0.004, 0.066]), $this->vision([
            'image_type' => 'plant_leaf',
            'crop' => 'Soybean',
            'health' => 'diseased',
            'candidates' => [['class' => null, 'name' => 'Frogeye leaf spot', 'likelihood' => 0.7]],
        ]));

        $this->assertSame('low_confidence', $analysis['status']);
        $this->assertLessThan(100, $analysis['cnn']['confidence']);
    }

    public function test_stored_analysis_is_re_rendered_in_another_language(): void
    {
        $analysis = $this->service()->decide($this->cnn([0.05, 0.85, 0.03, 0.04, 0.03]), $this->vision([
            'image_type' => 'plant_leaf',
            'crop' => 'Tomato',
            'health' => 'diseased',
            'candidates' => [['class' => 'Tomato___Late_blight', 'name' => 'Late blight', 'likelihood' => 0.8]],
        ]));

        $prediction = Prediction::create([
            'image_path' => 'predictions/test.jpg',
            'predicted_class' => 'Tomato___Late_blight',
            'confidence' => 85,
            'status' => 'disease_detected',
            'top_predictions' => [],
            'analysis' => $analysis,
        ]);

        $this->getJson('/api/predictions/'.$prediction->id.'?lang=en')
            ->assertOk()
            ->assertJsonPath('data.crop', 'Tomato')
            ->assertJsonPath('data.status_label', 'Potential disease detected')
            ->assertJsonPath('data.locale', 'en');

        $this->getJson('/api/predictions/'.$prediction->id.'?lang=hi')
            ->assertOk()
            ->assertJsonPath('data.crop', 'टमाटर')
            ->assertJsonPath('data.disease', 'पछेती झुलसा')
            ->assertJsonPath('data.status_label', 'संभावित रोग मिला')
            ->assertJsonPath('data.locale', 'hi');
    }

    public function test_a_stored_not_a_leaf_result_is_localised_too(): void
    {
        $prediction = Prediction::create([
            'image_path' => 'predictions/test.jpg',
            'predicted_class' => null,
            'confidence' => 0,
            'status' => 'no_leaf',
            'analysis' => $this->service()->decide($this->cnn([0.2, 0.2, 0.2, 0.2, 0.2]), $this->vision([
                'image_type' => 'not_plant',
                'confidence' => 0.95,
                'subject' => 'a person',
                'crop' => 'other',
            ])),
        ]);

        $this->getJson('/api/predictions/'.$prediction->id.'?lang=hi')
            ->assertOk()
            ->assertJsonPath('data.status', 'no_leaf')
            ->assertJsonPath('data.status_label', 'पत्ती नहीं मिली')
            ->assertJsonPath('data.message', 'यह पौधे की पत्ती की फोटो नहीं है। कृपया प्राकृतिक रोशनी में किसी एक फसल की पत्ती की नजदीकी फोटो अपलोड करें।');
    }

    public function test_gemini_31_client_uses_structured_config_and_ignores_thought_parts(): void
    {
        config([
            'ai.vision.enabled' => true,
            'ai.vision.provider' => 'gemini',
            'ai.vision.gemini.key' => 'test-gemini-key',
            'ai.vision.gemini.model' => 'gemini-3.1-pro-preview',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [
                        ['text' => '{"hidden":"reasoning"}', 'thought' => true],
                        ['text' => '{"image_type":"plant_leaf","confidence":0.9,"crop":"Tomato","health":"healthy","candidates":[]}'],
                    ]],
                ]],
            ], 200),
        ]);

        $result = app(VisionClient::class)->json('system prompt', 'user prompt', 'jpeg-bytes');

        $this->assertSame('plant_leaf', $result['image_type']);
        $this->assertSame('Tomato', $result['crop']);

        Http::assertSent(static function ($request) {
            return str_contains($request->url(), 'gemini-3.1-pro-preview:generateContent')
                && $request->hasHeader('x-goog-api-key', 'test-gemini-key');
        });
    }

    public function test_translator_translates_once_and_caches(): void
    {
        config([
            'ai.vision.enabled' => true,
            'ai.vision.provider' => 'anthropic',
            'ai.vision.anthropic.key' => 'test-key',
        ]);
        Cache::flush();

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['type' => 'text', 'text' => '{"strings":["नमस्ते"]}']],
            ], 200),
        ]);

        $translator = app(ResultTranslator::class);

        $this->assertSame(['Hello' => 'नमस्ते'], $translator->map(['Hello'], 'hi'));
        $this->assertSame(['Hello' => 'नमस्ते'], $translator->map(['Hello'], 'hi'));

        Http::assertSentCount(1);
    }

    public function test_translator_falls_back_to_english_when_the_ai_changes_the_structure(): void
    {
        config([
            'ai.vision.enabled' => true,
            'ai.vision.provider' => 'anthropic',
            'ai.vision.anthropic.key' => 'test-key',
        ]);
        Cache::flush();

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['type' => 'text', 'text' => '{"strings":["a","b"]}']],
            ], 200),
        ]);

        $this->assertSame(['Hello' => 'Hello'], app(ResultTranslator::class)->map(['Hello'], 'hi'));
    }

    private function service(): DiseasePredictionService
    {
        return app(DiseasePredictionService::class);
    }

    /**
     * Build the array the model step returns, from probabilities in CLASSES order.
     *
     * @param  list<float>  $probabilities
     * @return array<string, mixed>
     */
    private function cnn(array $probabilities): array
    {
        arsort($probabilities);
        $indexes = array_keys($probabilities);

        return [
            'class' => self::CLASSES[$indexes[0]],
            'confidence' => round($probabilities[$indexes[0]] * 100, 2),
            'margin' => round($probabilities[$indexes[0]] - $probabilities[$indexes[1]], 4),
            'probabilities' => $probabilities,
            'classes' => self::CLASSES,
            'meta' => ['mode' => 'leaf_crop', 'leaf_detected' => true, 'quality' => ['good']],
        ];
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array{state: string, result: array<string, mixed>}
     */
    private function vision(array $result): array
    {
        return [
            'state' => 'ok',
            'result' => array_merge([
                'image_type' => 'plant_leaf',
                'confidence' => 0.9,
                'subject' => 'a leaf',
                'crop' => 'other',
                'crop_name' => null,
                'health' => 'unclear',
                'candidates' => [],
                'symptoms' => [],
                'quality_issues' => [],
                'advice' => ['summary' => '', 'actions' => [], 'prevention' => []],
            ], $result),
        ];
    }
}
