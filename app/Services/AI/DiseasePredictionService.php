<?php

namespace App\Services\AI;

use RuntimeException;
use Throwable;

/**
 * Orchestrates one analysis:
 *
 *   1. EfficientNet (ONNX) scores the leaf locally.
 *   2. A vision-language model checks that the photo is really a leaf, names
 *      the crop and gives an independent opinion (optional, needs an API key).
 *   3. decide() fuses both into a language-neutral "analysis" array.
 *   4. present() turns that analysis into a localised API result. Because the
 *      analysis is stored, the result can be re-rendered in any language
 *      later without running the model again.
 */
class DiseasePredictionService
{
    public function __construct(
        private readonly OnnxModelService $onnx,
        private readonly ImagePreprocessor $preprocessor,
        private readonly LeafVisionService $vision,
        private readonly ResultTranslator $translator
    ) {}

    public function isReady(): bool
    {
        return $this->onnx->isReady();
    }

    public function visionReady(): bool
    {
        return $this->vision->isEnabled();
    }

    /**
     * Full analysis with the AI vision gate. Returns a language-neutral array.
     *
     * @return array<string, mixed>
     */
    public function analyse(string $imagePath): array
    {
        if (! $this->onnx->isReady()) {
            if ($this->vision->isEnabled()) {
                return $this->analyseVisionOnly($imagePath);
            }

            throw new RuntimeException($this->onnx->unavailableReason());
        }

        $mode = (string) config('ai.preprocess_mode', 'leaf_crop');
        $primary = $this->preprocessor->prepare($imagePath, $mode);
        $cnn = $this->infer($primary['tensor'], $primary['meta']);

        // A leaf crop can be too aggressive on unusual photos. Compare with the
        // model-card preprocessing and keep the more confident result.
        if ($mode === 'leaf_crop') {
            $threshold = (float) config('ai.confidence.fallback_confidence', 0.65);

            if (($cnn['confidence'] / 100) < $threshold) {
                $fallbackPrep = $this->preprocessor->prepare($imagePath, 'stretch');
                $fallback = $this->infer($fallbackPrep['tensor'], $fallbackPrep['meta']);

                if ($fallback['confidence'] > $cnn['confidence']) {
                    // Keep the leaf-detection facts from the primary pass.
                    $fallback['meta']['leaf_detected'] = $primary['meta']['leaf_detected'] ?? false;
                    $fallback['meta']['leaf_ratio'] = $primary['meta']['leaf_ratio'] ?? null;
                    $fallback['meta']['mode'] = $primary['meta']['mode'] ?? $mode;
                    $cnn = $fallback;
                }
            }
        }

        $visionState = $this->vision->inspect($imagePath, $cnn['classes']);

        return $this->decide($cnn, $visionState);
    }

    /**
     * Fallback used when the local ONNX model cannot run but an AI vision key
     * is configured. It returns the same analysis shape as decide() so the
     * stored result still renders and translates normally.
     *
     * @return array<string, mixed>
     */
    public function analyseVisionOnly(string $imagePath): array
    {
        try {
            $classes = $this->onnx->classes();
        } catch (Throwable) {
            $classes = [];
        }

        $visionState = $this->vision->inspect($imagePath, $classes);
        $vision = $visionState['result'] ?? null;

        if ($visionState['state'] !== 'ok' || ! is_array($vision)) {
            $visionError = trim((string) ($visionState['error'] ?? ''));
            $detail = $visionError !== '' ? ' Vision error: '.$visionError : '';

            throw new RuntimeException(
                'The local ONNX model is unavailable and the AI vision check failed.'.$detail.' '.$this->onnx->unavailableReason()
            );
        }

        $minReject = (float) config('ai.vision.min_reject_confidence', 0.6);
        $candidates = is_array($vision['candidates'] ?? null) ? $vision['candidates'] : [];
        $first = $candidates[0] ?? null;
        $first = is_array($first) ? $first : null;

        if ($vision['image_type'] !== 'plant_leaf') {
            $status = (float) $vision['confidence'] >= $minReject ? 'no_leaf' : 'low_confidence';
        } elseif ($vision['crop'] === 'other') {
            $status = 'unsupported_crop';
        } elseif (($first['class'] ?? null) !== null) {
            $status = ($vision['health'] ?? 'unclear') === 'healthy' ? 'healthy' : 'disease_detected';
        } else {
            $status = 'low_confidence';
        }

        $primary = match ($status) {
            'no_leaf' => ['source' => 'none', 'class' => null, 'name' => null, 'confidence' => 0.0],
            'unsupported_crop' => [
                'source' => 'vision',
                'class' => null,
                'name' => $first['name'] ?? null,
                'confidence' => round((float) ($first['likelihood'] ?? 0) * 100, 2),
            ],
            default => [
                'source' => 'vision',
                'class' => $first['class'] ?? null,
                'name' => $first['name'] ?? null,
                'confidence' => round((float) ($first['likelihood'] ?? 0) * 100, 2),
            ],
        };

        return [
            'version' => 2,
            'status' => $status,
            'primary' => $primary,
            'top' => $status === 'no_leaf' ? [] : $this->visionEntries($candidates),
            'agreement' => null,
            'crop_support' => null,
            'cnn' => null,
            'meta' => [
                'mode' => 'vision',
                'leaf_detected' => $vision['image_type'] === 'plant_leaf',
                'leaf_ratio' => null,
                'blur_score' => null,
                'brightness' => null,
                'quality' => [],
            ],
            'vision_state' => 'ok',
            'vision' => $vision,
        ];
    }

    /**
     * Convenience wrapper: analyse and localise in one call.
     *
     * @return array<string, mixed>
     */
    public function predict(string $imagePath): array
    {
        return $this->present($this->analyse($imagePath));
    }

    /**
     * Used by the benchmark command: local model only, no AI vision gate, so
     * preprocessing and TTA settings can be compared fairly.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function predictFile(string $imagePath, array $options = []): array
    {
        $prepared = $this->preprocessor->prepare(
            $imagePath,
            $options['mode'] ?? (string) config('ai.preprocess_mode', 'leaf_crop')
        );

        $cnn = $this->infer(
            $prepared['tensor'],
            $prepared['meta'],
            (bool) ($options['tta'] ?? config('ai.tta', true))
        );

        $analysis = $this->decide($cnn, ['state' => 'disabled', 'result' => null]);
        $result = $this->present($analysis);
        $result['class'] = $analysis['cnn']['class'];
        $result['confidence'] = $analysis['cnn']['confidence'];

        return $result;
    }

    /**
     * Fuse the local model and the optional AI vision check.
     *
     * @param  array{class: string, confidence: float, margin: float, probabilities: array<int, float>, classes: list<string>, meta: array<string, mixed>}  $cnn
     * @param  array{state: string, result: ?array<string, mixed>}  $visionState
     * @return array<string, mixed>
     */
    public function decide(array $cnn, array $visionState): array
    {
        $classes = $cnn['classes'];
        $meta = (array) $cnn['meta'];
        $vision = $visionState['result'] ?? null;
        $visionStatus = (string) ($visionState['state'] ?? 'disabled');

        $low = (float) config('ai.confidence.low_confidence', 0.55);
        $minMargin = (float) config('ai.confidence.min_margin', 0.15);
        $agreeFloor = (float) config('ai.confidence.agreement_confidence', 0.35);
        $minSupport = (float) config('ai.confidence.min_crop_support', 0.10);
        $minReject = (float) config('ai.vision.min_reject_confidence', 0.6);

        $probabilities = $cnn['probabilities'];
        $cropSupport = null;
        $status = null;
        $visionLeaf = false;

        if ($vision !== null) {
            if ($vision['image_type'] !== 'plant_leaf') {
                if ((float) $vision['confidence'] >= $minReject) {
                    $status = 'no_leaf';
                }
            } elseif ($vision['crop'] === 'other') {
                $status = 'unsupported_crop';
            } else {
                $visionLeaf = true;
                $cropSupport = $this->cropSupport($probabilities, $classes, (string) $vision['crop']);
                $probabilities = $this->conditionOnCrop($probabilities, $classes, (string) $vision['crop']);
            }
        }

        $indexes = array_keys($probabilities);
        $bestIndex = (int) ($indexes[0] ?? 0);
        $secondIndex = (int) ($indexes[1] ?? -1);
        $bestProbability = (float) ($probabilities[$bestIndex] ?? 0.0);
        $secondProbability = (float) ($probabilities[$secondIndex] ?? 0.0);
        $margin = $bestProbability - $secondProbability;
        $cnnClass = (string) ($classes[$bestIndex] ?? 'Unknown');
        $cnnConfidence = round($bestProbability * 100, 2);
        $cnnHealthy = $this->pathogenOf($cnnClass) === 'healthy';

        $agreement = null;
        $visionClass = null;
        $visionName = null;
        $visionLikelihood = 0.0;

        if ($visionLeaf) {
            $candidate = $vision['candidates'][0] ?? null;

            if (is_array($candidate)) {
                $visionClass = $candidate['class'];
                $visionName = $candidate['name'];
                $visionLikelihood = (float) $candidate['likelihood'];
            }

            if ($visionClass !== null) {
                $agreement = $visionClass === $cnnClass;
            } elseif (($vision['health'] ?? 'unclear') === 'diseased') {
                // The AI sees a problem that is not among the 38 trained classes.
                $agreement = false;
            }

            $enoughSupport = ($cropSupport ?? 0.0) >= $minSupport;
            $strong = $bestProbability >= $low && $margin >= $minMargin && $enoughSupport;
            $visionConfidence = (float) ($vision['confidence'] ?? 0.0);
            $visionStrong = $visionName !== null
                && $visionLikelihood >= 0.72
                && $visionConfidence >= 0.72;

            if ($agreement === true) {
                $status = ($bestProbability >= $agreeFloor && $enoughSupport)
                    ? ($cnnHealthy ? 'healthy' : 'disease_detected')
                    : 'low_confidence';
            } elseif ($agreement === null && $strong) {
                $status = $cnnHealthy ? 'healthy' : 'disease_detected';
            } elseif ($agreement === false && $visionStrong) {
                // A strong vision opinion from Gemini 3.1 is more reliable on
                // real phone photos than the small local model. Keep the
                // disagreement visible, but use the vision diagnosis.
                $status = ($vision['health'] ?? 'unclear') === 'healthy' ? 'healthy' : 'disease_detected';
            } else {
                $status = 'low_confidence';
            }
        } elseif ($status === null && $vision !== null) {
            // The AI doubts it is a leaf but is not sure enough to reject it.
            $status = 'low_confidence';
        } elseif ($status === null) {
            // Local model only: leaf-colour heuristics plus confidence rules.
            $leafMode = ($meta['mode'] ?? '') === 'leaf_crop';
            $leafDetected = (bool) ($meta['leaf_detected'] ?? false);
            $blankLike = ((float) ($meta['white_ratio'] ?? 0.0) >= 0.35)
                || ((float) ($meta['mean_saturation'] ?? 1.0) < 0.10);

            if ($leafMode && ! $leafDetected && ($blankLike || $bestProbability < $low)) {
                $status = 'no_leaf';
            } elseif ($blankLike && $bestProbability < 0.55) {
                $status = 'no_leaf';
            } elseif ($bestProbability < $low || $margin < $minMargin) {
                $status = 'low_confidence';
            } else {
                $status = $cnnHealthy ? 'healthy' : 'disease_detected';
            }
        }

        // --- headline entry ------------------------------------------------
        $primary = ['source' => 'model', 'class' => $cnnClass, 'name' => null, 'confidence' => $cnnConfidence];
        $top = [];

        if ($status === 'no_leaf') {
            $primary = ['source' => 'none', 'class' => null, 'name' => null, 'confidence' => 0.0];
        } elseif ($status === 'unsupported_crop') {
            $first = $vision['candidates'][0] ?? null;
            $primary = [
                'source' => 'vision',
                'class' => null,
                'name' => is_array($first) ? $first['name'] : null,
                'confidence' => is_array($first) ? round($first['likelihood'] * 100, 2) : 0.0,
            ];
            $top = $this->visionEntries($vision['candidates'] ?? []);
        } else {
            foreach (array_slice($probabilities, 0, 3, true) as $index => $score) {
                $top[] = [
                    'class' => (string) ($classes[$index] ?? 'Unknown'),
                    'name' => null,
                    'confidence' => round($score * 100, 2),
                    'source' => 'model',
                ];
            }

            if ($visionLeaf && $agreement === false) {
                $visionEntries = $this->visionEntries($vision['candidates'] ?? []);
                $modelEntries = $top;
                $merged = [];
                $seen = [];

                $headlineVision = $visionName !== null
                    && (($visionLikelihood >= 0.72 && (float) ($vision['confidence'] ?? 0.0) >= 0.72)
                        || $visionLikelihood * 100 > $cnnConfidence);

                if ($headlineVision) {
                    $primary = [
                        'source' => 'vision',
                        'class' => $visionClass,
                        'name' => $visionName,
                        'confidence' => round($visionLikelihood * 100, 2),
                    ];

                    foreach (array_merge($visionEntries, $modelEntries) as $entry) {
                        $key = $entry['class'] ?? 'other:'.($entry['name'] ?? '');
                        if (! isset($seen[$key])) {
                            $seen[$key] = true;
                            $merged[] = $entry;
                        }
                    }
                } else {
                    $merged = $modelEntries;

                    foreach ($visionEntries as $entry) {
                        $key = $entry['class'] ?? 'other:'.($entry['name'] ?? '');
                        if (! isset($seen[$key])) {
                            $seen[$key] = true;
                            $merged[] = $entry;
                        }
                    }
                }

                $top = array_slice($merged, 0, 5);
            }
        }

        return [
            'version' => 2,
            'status' => $status,
            'primary' => $primary,
            'top' => $top,
            'agreement' => $agreement,
            'crop_support' => $cropSupport !== null ? round($cropSupport, 4) : null,
            'cnn' => ['class' => $cnnClass, 'confidence' => $cnnConfidence],
            'meta' => [
                'mode' => $meta['mode'] ?? null,
                'leaf_detected' => (bool) ($meta['leaf_detected'] ?? false),
                'leaf_ratio' => $meta['leaf_ratio'] ?? null,
                'blur_score' => $meta['blur_score'] ?? null,
                'brightness' => $meta['brightness'] ?? null,
                'white_ratio' => $meta['white_ratio'] ?? null,
                'mean_saturation' => $meta['mean_saturation'] ?? null,
                'quality' => (array) ($meta['quality'] ?? []),
            ],
            'vision_state' => $visionStatus,
            'vision' => $vision,
        ];
    }

    /**
     * Turn a stored, language-neutral analysis into the API result for the
     * current app locale.
     *
     * @param  array<string, mixed>  $analysis
     * @return array<string, mixed>
     */
    public function present(array $analysis): array
    {
        $status = (string) ($analysis['status'] ?? 'low_confidence');
        $status = $status === 'inconclusive' ? 'low_confidence' : $status;

        $locale = app()->getLocale();
        $primary = (array) ($analysis['primary'] ?? []);
        $vision = is_array($analysis['vision'] ?? null) ? $analysis['vision'] : null;
        $meta = (array) ($analysis['meta'] ?? []);
        $visionState = (string) ($analysis['vision_state'] ?? 'disabled');
        $agreement = $analysis['agreement'] ?? null;

        $class = isset($primary['class']) && is_string($primary['class']) && $primary['class'] !== ''
            ? $primary['class']
            : null;
        $info = $class !== null ? $this->diseaseInfo($class) : null;
        $hasClassGuidance = $info !== null && in_array($status, ['healthy', 'disease_detected', 'low_confidence'], true);

        // Free text written by the AI (English) that may need translating.
        $strings = [];
        $subject = $vision !== null ? (string) ($vision['subject'] ?? '') : '';
        if ($status === 'no_leaf') {
            $strings[] = $subject;
        }

        if ($status === 'unsupported_crop' && $vision !== null) {
            $strings = array_merge($strings, $this->adviceStrings($vision));
        }

        $needsCropName = $status === 'unsupported_crop' || $class === null;

        foreach ((array) ($analysis['top'] ?? []) as $entry) {
            if (is_array($entry) && ($entry['class'] ?? null) === null) {
                $strings[] = (string) ($entry['name'] ?? '');
                $needsCropName = true;
            }
        }

        if ($class === null) {
            $strings[] = (string) ($primary['name'] ?? '');
        }

        if ($needsCropName && $status !== 'no_leaf' && $vision !== null) {
            $strings[] = (string) ($vision['crop_name'] ?? '');
        }

        $words = $this->translator->map($strings, $locale);
        $say = static fn (?string $english): string => $english === null ? '' : ($words[$english] ?? $english);

        // Crop and disease labels for the headline.
        if ($status === 'no_leaf') {
            $crop = '';
            $disease = $this->statusLabel('no_leaf');
        } elseif ($info !== null) {
            $crop = $this->localizedCrop($info['crop']);
            $disease = $this->localizedDisease((string) $class, $info['disease']);
        } elseif ($status === 'unsupported_crop' || $status === 'low_confidence' || ($class === null && $vision !== null)) {
            $crop = $say($vision['crop_name'] ?? null);
            $disease = $say($primary['name'] ?? null);
        } else {
            $crop = '';
            $disease = '';
        }

        // Top predictions (model + optional AI entries).
        $top = [];
        foreach ((array) ($analysis['top'] ?? []) as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $entryClass = isset($entry['class']) && is_string($entry['class']) ? $entry['class'] : null;

            if ($entryClass !== null) {
                $entryInfo = $this->diseaseInfo($entryClass);
                $entryCrop = $this->localizedCrop($entryInfo['crop']);
                $entryDisease = $this->localizedDisease($entryClass, $entryInfo['disease']);
            } else {
                $entryCrop = $say($vision['crop_name'] ?? null);
                $entryDisease = $say($entry['name'] ?? null);
            }

            $top[] = [
                'class' => $entryClass,
                'crop' => $entryCrop,
                'disease' => $entryDisease,
                'confidence' => round((float) ($entry['confidence'] ?? 0), 2),
                'source' => (string) ($entry['source'] ?? 'model'),
            ];
        }

        // Guidance text.
        $details = [];
        $detailsLocale = $locale;

        if ($status === 'no_leaf' || $status === 'low_confidence') {
            $recommendations = $this->translationArray('diseases.messages.capture_tips', []);
        } elseif ($status === 'unsupported_crop' && $vision !== null) {
            $recommendations = array_values(array_filter(array_map(
                $say,
                $this->adviceStrings($vision)
            )));
        } elseif (($primary['source'] ?? '') === 'vision' && $vision !== null) {
            $recommendations = array_values(array_filter(array_map(
                $say,
                $this->adviceStrings($vision)
            )));
        } elseif ($status === 'healthy') {
            $recommendations = $this->translationArray('diseases.messages.healthy_advice', [
                'No disease pattern was identified by this model.',
                'Continue routine crop monitoring.',
                'This result does not guarantee the plant is disease-free.',
            ]);
        } else {
            $pathogen = (string) ($info['pathogen'] ?? 'unknown');
            $recommendations = array_values(array_filter(array_merge(
                [$this->translation('diseases.pathogens.'.$pathogen.'.summary', '')],
                $this->translationArray('diseases.pathogens.'.$pathogen.'.organic', []),
                $this->translationArray('diseases.pathogens.'.$pathogen.'.chemical', []),
                $this->translationArray('diseases.pathogens.'.$pathogen.'.prevention', [])
            )));
        }

        if ($hasClassGuidance) {
            $english = $this->englishDetails($info);
            $translatable = array_intersect_key($english, array_flip(['symptoms', 'favourable', 'organic', 'chemical', 'prevention']));
            $translated = $this->translator->translate($translatable, $locale);

            $details = array_merge($english, $translated ?? []);
            $detailsLocale = $translated !== null ? $locale : 'en';
        }

        // Messages shown under the status banner.
        $message = match (true) {
            $status === 'no_leaf' => $this->translation('diseases.messages.not_a_leaf', 'This is not a plant leaf picture. Please upload a close-up photo of a single crop leaf.'),
            $status === 'unsupported_crop' => $this->translation('diseases.messages.unsupported_crop', 'This looks like a plant leaf, but the crop is not supported by the trained model. The result below is an AI visual opinion.'),
            $status === 'low_confidence' && $agreement === false => $this->translation('diseases.messages.models_disagree', 'The trained model and the AI visual check disagree. Treat this as a hint only.'),
            $status === 'low_confidence' => $this->translation('diseases.messages.low_confidence', 'The model is not confident. Try a clearer, closer photo.'),
            default => null,
        };

        $subjectLabel = ($status === 'no_leaf' && $subject !== '')
            ? __('diseases.messages.looks_like', ['subject' => $say($subject)])
            : null;

        return [
            'class' => $class,
            'crop' => $crop,
            'disease' => $disease,
            'pathogen' => $info['pathogen'] ?? null,
            'confidence' => round((float) ($primary['confidence'] ?? 0), 2),
            'status' => $status,
            'status_label' => $this->statusLabel($status),
            'message' => $message,
            'subject' => $status === 'no_leaf' ? $say($subject) : null,
            'subject_label' => is_string($subjectLabel) ? $subjectLabel : null,
            'source' => (string) ($primary['source'] ?? 'model'),
            'agreement' => $agreement,
            'ai_checked' => $visionState === 'ok',
            'top_predictions' => $top,
            'recommendations' => $recommendations,
            'details' => $details,
            'details_locale' => $detailsLocale,
            'quality' => $this->qualityMessages($meta, $vision, $visionState),
            'meta' => [
                'mode' => $meta['mode'] ?? null,
                'leaf_detected' => (bool) ($meta['leaf_detected'] ?? false),
                'leaf_ratio' => $meta['leaf_ratio'] ?? null,
                'blur_score' => $meta['blur_score'] ?? null,
                'brightness' => $meta['brightness'] ?? null,
                'white_ratio' => $meta['white_ratio'] ?? null,
                'mean_saturation' => $meta['mean_saturation'] ?? null,
                'crop_support' => $analysis['crop_support'] ?? null,
                'vision_state' => $visionState,
            ],
            'disclaimer' => __('diseases.messages.disclaimer'),
            'locale' => $locale,
        ];
    }

    /**
     * Localised labels for a stored prediction row.
     *
     * @return array<string, mixed>
     */
    public function describeClass(string $class): array
    {
        $info = $this->diseaseInfo($class);

        return [
            'class' => $class,
            'crop' => $this->localizedCrop($info['crop']),
            'disease' => $this->localizedDisease($class, $info['disease']),
            'crop_key' => $info['crop'],
            'pathogen' => $info['pathogen'],
        ];
    }

    public function statusLabel(string $status): string
    {
        // Older stored rows used "inconclusive"; map them to the current label.
        $status = $status === 'inconclusive' ? 'low_confidence' : $status;

        $label = __('diseases.status.'.$status);

        return is_string($label) && ! str_starts_with($label, 'diseases.') ? $label : ucwords(str_replace('_', ' ', $status));
    }

    /**
     * @param  array{tensor: array, meta: array}  $prepared
     * @return array{class: string, confidence: float, margin: float, probabilities: array<int, float>, classes: list<string>, meta: array<string, mixed>}
     */
    private function infer(array $tensor, array $meta, ?bool $useTta = null): array
    {
        $classes = $this->onnx->classes();
        $useTta ??= (bool) config('ai.tta', true);
        $temperature = max(0.1, (float) config('ai.confidence.temperature', 1.0));

        $logits = $this->runModel($tensor);
        $probabilities = $this->softmax($logits, $temperature);

        if ($useTta) {
            $flipped = $this->preprocessor->flipTensor($tensor);
            $flippedLogits = $this->runModel($flipped);
            $flippedProbabilities = $this->softmax($flippedLogits, $temperature);

            foreach ($probabilities as $index => $value) {
                $probabilities[$index] = ($value + ($flippedProbabilities[$index] ?? 0.0)) / 2;
            }
        }

        if (count($probabilities) !== count($classes)) {
            throw new RuntimeException(
                'Model output count ('.count($probabilities).') does not match class count ('.count($classes).').'
            );
        }

        arsort($probabilities);
        $indexes = array_keys($probabilities);
        $bestIndex = (int) ($indexes[0] ?? 0);
        $secondIndex = (int) ($indexes[1] ?? $bestIndex);
        $bestProbability = (float) ($probabilities[$bestIndex] ?? 0.0);
        $secondProbability = (float) ($probabilities[$secondIndex] ?? 0.0);

        return [
            'class' => (string) ($classes[$bestIndex] ?? 'Unknown'),
            'confidence' => round($bestProbability * 100, 2),
            'margin' => round(max(0.0, $bestProbability - $secondProbability), 4),
            'probabilities' => $probabilities,
            'classes' => $classes,
            'meta' => $meta,
        ];
    }

    private function runModel(array $tensor): array
    {
        $raw = $this->onnx->model()->predict([
            $this->onnx->inputName() => $tensor,
        ]);

        return $this->extractLogits($raw);
    }

    private function extractLogits(mixed $value): array
    {
        if (is_array($value) && isset($value['logits'])) {
            $value = $value['logits'];
        }

        // ONNX Runtime may return output tensors nested as [batch][classes].
        while (is_array($value) && count($value) === 1 && is_array(reset($value))) {
            $value = reset($value);
        }

        if (! is_array($value) || $value === []) {
            throw new RuntimeException('Unexpected or empty ONNX model output.');
        }

        return array_map('floatval', array_values($value));
    }

    private function softmax(array $logits, float $temperature = 1.0): array
    {
        $scaled = array_map(static fn ($value) => $value / $temperature, $logits);
        $max = max($scaled);
        $exp = array_map(static fn ($value) => exp($value - $max), $scaled);
        $sum = array_sum($exp);

        if ($sum <= 0) {
            throw new RuntimeException('Could not calculate model probabilities.');
        }

        return array_map(static fn ($value) => $value / $sum, $exp);
    }

    /**
     * Total probability the model gives to every class of one crop.
     *
     * @param  array<int, float>  $probabilities
     * @param  list<string>  $classes
     */
    private function cropSupport(array $probabilities, array $classes, string $crop): float
    {
        $sum = 0.0;

        foreach ($probabilities as $index => $probability) {
            if (str_starts_with((string) ($classes[$index] ?? ''), $crop.'___')) {
                $sum += $probability;
            }
        }

        return $sum;
    }

    /**
     * Restrict the prediction to one crop and renormalise. Crops with a single
     * class (for example Soybean = healthy only) are left untouched, because
     * renormalising one class would always give a meaningless 100%.
     *
     * @param  array<int, float>  $probabilities
     * @param  list<string>  $classes
     * @return array<int, float>
     */
    private function conditionOnCrop(array $probabilities, array $classes, string $crop): array
    {
        $subset = [];

        foreach ($probabilities as $index => $probability) {
            if (str_starts_with((string) ($classes[$index] ?? ''), $crop.'___')) {
                $subset[$index] = $probability;
            }
        }

        $sum = array_sum($subset);

        if (count($subset) < 2 || $sum <= 0) {
            return $probabilities;
        }

        foreach ($subset as $index => $probability) {
            $subset[$index] = $probability / $sum;
        }

        arsort($subset);

        return $subset;
    }

    /**
     * @param  list<array{class: ?string, name: ?string, likelihood: float}>  $candidates
     * @return list<array{class: ?string, name: ?string, confidence: float, source: string}>
     */
    private function visionEntries(array $candidates): array
    {
        $entries = [];

        foreach ($candidates as $candidate) {
            $entries[] = [
                'class' => $candidate['class'],
                'name' => $candidate['name'],
                'confidence' => round($candidate['likelihood'] * 100, 2),
                'source' => 'vision',
            ];
        }

        return $entries;
    }

    /**
     * @param  array<string, mixed>  $vision
     * @return list<string>
     */
    private function adviceStrings(array $vision): array
    {
        $advice = (array) ($vision['advice'] ?? []);

        return array_values(array_filter(array_merge(
            [(string) ($advice['summary'] ?? '')],
            array_map('strval', (array) ($advice['actions'] ?? [])),
            array_map('strval', (array) ($advice['prevention'] ?? []))
        ), static fn (string $text) => $text !== ''));
    }

    private function pathogenOf(string $class): string
    {
        return $this->diseaseInfo($class)['pathogen'];
    }

    /**
     * @return array<string, mixed>
     */
    private function englishDetails(array $info): array
    {
        return [
            'symptoms' => $info['symptoms'] ?? [],
            'favourable' => $info['favourable'] ?? [],
            'organic' => $info['organic'] ?? [],
            'chemical' => $info['chemical'] ?? [],
            'prevention' => $info['prevention'] ?? [],
            'sources' => $info['sources'] ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     * @param  ?array<string, mixed>  $vision
     * @return list<string>
     */
    private function qualityMessages(array $meta, ?array $vision, string $visionState): array
    {
        $flags = (array) ($meta['quality'] ?? []);

        foreach ((array) ($vision['quality_issues'] ?? []) as $issue) {
            $flags[] = match ($issue) {
                'overexposed' => 'bright',
                default => (string) $issue,
            };
        }

        $messages = [];

        foreach (array_unique($flags) as $flag) {
            $message = $this->translation('diseases.messages.quality.'.$flag, '');
            if ($message !== '') {
                $messages[] = $message;
            }
        }

        // "good" next to a blur/dark warning from the AI would contradict itself.
        if (count($messages) > 1) {
            $good = $this->translation('diseases.messages.quality.good', '');
            $messages = array_values(array_filter($messages, static fn (string $message) => $message !== $good));
        }

        if (($meta['mode'] ?? '') === 'leaf_crop' && ! ($meta['leaf_detected'] ?? false) && $vision === null) {
            $messages[] = $this->translation('diseases.messages.quality.no_leaf', '');
        }

        if ($visionState === 'error') {
            $messages[] = $this->translation('diseases.messages.vision_unavailable', '');
        }

        return array_values(array_filter($messages));
    }

    /**
     * @return array<string, mixed>
     */
    private function diseaseInfo(string $class): array
    {
        $configured = (array) config('diseases.'.$class, []);

        if ($configured !== []) {
            return array_merge([
                'crop' => 'Unknown',
                'disease' => 'Unknown',
                'pathogen' => 'unknown',
                'symptoms' => [],
                'favourable' => [],
                'organic' => [],
                'chemical' => [],
                'prevention' => [],
                'sources' => [],
            ], $configured);
        }

        // classes.json is the source of truth for unknown/missing config entries.
        $parts = explode('___', $class, 2);
        $crop = str_replace('_', ' ', $parts[0] ?? 'Unknown');
        $disease = str_replace('_', ' ', $parts[1] ?? 'Unknown');

        return [
            'crop' => ucwords($crop),
            'disease' => ucwords($disease),
            'pathogen' => str_contains(strtolower($disease), 'healthy') ? 'healthy' : 'unknown',
            'symptoms' => [],
            'favourable' => [],
            'organic' => [],
            'chemical' => [],
            'prevention' => [],
            'sources' => [],
        ];
    }

    private function localizedCrop(string $crop): string
    {
        $key = 'diseases.crops.'.$crop;
        $translated = __($key);

        if (is_string($translated) && ! str_starts_with($translated, 'diseases.')) {
            return $translated;
        }

        return $crop;
    }

    private function localizedDisease(string $class, string $fallback): string
    {
        $key = 'diseases.diseases.'.$class;
        $translated = __($key);

        if (is_string($translated) && ! str_starts_with($translated, 'diseases.')) {
            return $translated;
        }

        return $fallback;
    }

    private function translation(string $key, string $fallback): string
    {
        $translated = __($key);

        return is_string($translated) && ! str_starts_with($translated, $key) ? $translated : $fallback;
    }

    private function translationArray(string $key, array $fallback): array
    {
        $translated = __($key);

        return is_array($translated) ? $translated : $fallback;
    }
}
