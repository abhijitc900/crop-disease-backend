<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Asks a vision-language model three things about the upload:
 *   1. Is this really a plant leaf (or a screenshot, person, object ...)?
 *   2. Which crop is it?
 *   3. What does it independently think is wrong with it?
 *
 * The answer is validated and normalised so the rest of the app never has
 * to trust free-form model output.
 */
class LeafVisionService
{
    private const IMAGE_TYPES = ['plant_leaf', 'plant_other', 'not_plant'];

    private const QUALITY_ISSUES = [
        'blur', 'dark', 'overexposed', 'too_far', 'multiple_leaves',
        'leaf_partially_visible', 'cluttered_background',
    ];

    public function __construct(
        private readonly VisionClient $client,
        private readonly ImagePreprocessor $preprocessor
    ) {}

    public function isEnabled(): bool
    {
        return $this->client->isEnabled();
    }

    /**
     * @param  list<string>  $classes  class names from classes.json
     * @return array{state: string, result: ?array<string, mixed>, error?: string}
     *                                                                                   state is "ok", "disabled" or "error"
     */
    public function inspect(string $imagePath, array $classes): array
    {
        if (! $this->client->isEnabled()) {
            return ['state' => 'disabled', 'result' => null];
        }

        try {
            $jpeg = $this->preprocessor->jpegForVision($imagePath, (int) config('ai.vision.max_side', 1024));
            $raw = $this->client->json($this->systemPrompt($classes), $this->userPrompt(), $jpeg, 1500);

            return ['state' => 'ok', 'result' => $this->normalise($raw, $classes)];
        } catch (Throwable $exception) {
            // Never fail the whole analysis because the optional AI check failed.
            $message = $exception->getMessage();
            Log::warning('AI vision check failed: '.$message);

            return ['state' => 'error', 'result' => null, 'error' => $message];
        }
    }

    /**
     * @param  list<string>  $classes
     * @return list<string>
     */
    public function crops(array $classes): array
    {
        return array_values(array_unique(array_map(
            static fn (string $class) => explode('___', $class, 2)[0],
            $classes
        )));
    }

    /**
     * @param  list<string>  $classes
     */
    private function systemPrompt(array $classes): string
    {
        $crops = implode(', ', $this->crops($classes));
        $classList = implode("\n", array_map(static fn (string $class) => '- '.$class, $classes));

        return <<<PROMPT
You are the image-screening stage of a crop-disease diagnosis app used by farmers in India.
You receive ONE photo. Reply with a single JSON object and nothing else (no markdown, no commentary).

Step 1 - image_type (be strict, this protects farmers from nonsense results):
- "plant_leaf": a real plant leaf or leaves are the clear main subject of a photograph.
- "plant_other": plant material but no clear leaf as the main subject (whole field or tree, fruit, flower, stem, roots, seeds, soil).
- "not_plant": anything else - people, faces, animals, insects only, food, documents, screenshots, web pages, apps, charts, objects, buildings, vehicles, landscapes, drawings, illustrations, emoji, artificial or plastic plants, blank or unreadable images.
A screenshot or photo of a screen is "not_plant" even if it contains a leaf picture.

Step 2 - crop: the exact crop name if it is one of these supported crops, otherwise "other":
{$crops}
Never force a crop. Use "other" when the plant is not on the list or you cannot tell (for example bean, rice, wheat, cotton, mango, banana, brinjal, chilli, okra, sugarcane).

Step 3 - disease opinion (only when image_type is "plant_leaf"):
- health: "healthy", "diseased" or "unclear".
- candidates: up to 3 most likely diagnoses, best first. "class" must be EXACTLY one of the supported classes below, or "other" when the real problem is not on the list (also use "other" for nutrient deficiency, sunburn, pest or mechanical damage). Always add a short English "name". If the leaf looks healthy and the crop is supported, use that crop's "___healthy" class.
- "likelihood" is honest, 0 to 1. Do not inflate it. If you cannot tell, keep it low.

Supported classes:
{$classList}

Return exactly this JSON shape:
{
  "image_type": "plant_leaf" | "plant_other" | "not_plant",
  "confidence": 0.0-1.0,
  "subject": "max 12 words, plain English: what the photo mainly shows",
  "crop": "<supported crop or other>",
  "crop_name": "common English name of the plant, or null",
  "health": "healthy" | "diseased" | "unclear",
  "candidates": [{"class": "<supported class or other>", "name": "<English name>", "likelihood": 0.0-1.0}],
  "symptoms": ["up to 4 short visible symptoms, English"],
  "quality_issues": ["blur" | "dark" | "overexposed" | "too_far" | "multiple_leaves" | "leaf_partially_visible" | "cluttered_background"],
  "advice": {
    "summary": "one sentence, English",
    "actions": ["up to 4 practical, safe treatment steps. No dosages. Tell the farmer to follow the product label and local advice."],
    "prevention": ["up to 3 prevention steps"]
  }
}
"confidence" is how sure you are about image_type and crop. When image_type is not "plant_leaf", use empty arrays for candidates, symptoms and advice lists.
PROMPT;
    }

    private function userPrompt(): string
    {
        return 'Analyse this photo and return the JSON object.';
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  list<string>  $classes
     * @return array<string, mixed>
     */
    private function normalise(array $raw, array $classes): array
    {
        $type = (string) ($raw['image_type'] ?? '');

        if (! in_array($type, self::IMAGE_TYPES, true)) {
            throw new RuntimeException('The vision model returned an invalid image_type.');
        }

        $crops = $this->crops($classes);
        $crop = (string) ($raw['crop'] ?? 'other');
        if (! in_array($crop, $crops, true)) {
            $crop = 'other';
        }

        $health = (string) ($raw['health'] ?? 'unclear');
        if (! in_array($health, ['healthy', 'diseased', 'unclear'], true)) {
            $health = 'unclear';
        }

        $confidence = $this->clamp((float) ($raw['confidence'] ?? 0.0));
        $candidates = $type === 'plant_leaf' ? $this->candidates($raw, $classes, $crop) : [];

        if ($type === 'plant_leaf' && $health === 'healthy' && $crop !== 'other' && ! $this->hasRealClass($candidates)) {
            $healthyClass = $crop.'___healthy';
            if (in_array($healthyClass, $classes, true)) {
                array_unshift($candidates, ['class' => $healthyClass, 'name' => 'Healthy', 'likelihood' => 0.8]);
            }
        }

        $advice = (array) ($raw['advice'] ?? []);

        return [
            'image_type' => $type,
            'confidence' => $confidence,
            'subject' => $this->text($raw['subject'] ?? '', 160),
            'crop' => $type === 'plant_leaf' ? $crop : 'other',
            'crop_name' => $this->text($raw['crop_name'] ?? '', 80) ?: null,
            'health' => $type === 'plant_leaf' ? $health : 'unclear',
            'candidates' => array_slice($candidates, 0, 3),
            'symptoms' => $this->textList($raw['symptoms'] ?? [], 4),
            'quality_issues' => array_values(array_intersect(
                self::QUALITY_ISSUES,
                array_map('strval', (array) ($raw['quality_issues'] ?? []))
            )),
            'advice' => [
                'summary' => $this->text($advice['summary'] ?? '', 300),
                'actions' => $this->textList($advice['actions'] ?? [], 4),
                'prevention' => $this->textList($advice['prevention'] ?? [], 3),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  list<string>  $classes
     * @return list<array{class: ?string, name: ?string, likelihood: float}>
     */
    private function candidates(array $raw, array $classes, string $crop): array
    {
        $candidates = [];

        foreach ((array) ($raw['candidates'] ?? []) as $candidate) {
            if (! is_array($candidate)) {
                continue;
            }

            $class = (string) ($candidate['class'] ?? 'other');
            $isReal = in_array($class, $classes, true);

            // A class from a different crop than the one named contradicts itself.
            if ($isReal && $crop !== 'other' && ! str_starts_with($class, $crop.'___')) {
                continue;
            }

            $candidates[] = [
                'class' => $isReal ? $class : null,
                'name' => $this->text($candidate['name'] ?? '', 120) ?: null,
                'likelihood' => $this->clamp((float) ($candidate['likelihood'] ?? 0.0)),
            ];
        }

        usort($candidates, static fn (array $a, array $b) => $b['likelihood'] <=> $a['likelihood']);

        return $candidates;
    }

    /**
     * @param  list<array{class: ?string, name: ?string, likelihood: float}>  $candidates
     */
    private function hasRealClass(array $candidates): bool
    {
        foreach ($candidates as $candidate) {
            if ($candidate['class'] !== null) {
                return true;
            }
        }

        return false;
    }

    private function clamp(float $value): float
    {
        return round(min(1.0, max(0.0, $value)), 4);
    }

    private function text(mixed $value, int $limit): string
    {
        return mb_substr(trim((string) (is_scalar($value) ? $value : '')), 0, $limit);
    }

    /**
     * @return list<string>
     */
    private function textList(mixed $value, int $max): array
    {
        $items = [];

        foreach ((array) $value as $item) {
            $text = $this->text($item, 240);
            if ($text !== '') {
                $items[] = $text;
            }
        }

        return array_slice($items, 0, $max);
    }
}
