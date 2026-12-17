<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PredictDiseaseRequest;
use App\Models\Prediction;
use App\Services\AI\DiseasePredictionService;
use App\Services\PlanLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CropDiseaseController extends Controller
{
    public function __construct(
        private readonly DiseasePredictionService $predictionService,
        private readonly PlanLimitService $limits,
    ) {}

    public function modelStatus(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'model_ready' => $this->predictionService->isReady(),
            'vision_ready' => $this->predictionService->visionReady(),
            'model_name' => 'EfficientNetV2-S Crop Disease Classifier',
            'classes' => count((array) config('diseases')),
            'supported_locales' => config('locales.supported'),
            'locale_names' => config('locales.names'),
        ]);
    }

    public function predict(PredictDiseaseRequest $request): JsonResponse
    {
        $user = $this->currentUser($request);
        $this->limits->ensureCanScan($user);

        $file = $request->file('image');
        $path = $file->store('predictions', 'public');

        try {
            $absolutePath = Storage::disk('public')->path($path);
            $analysis = $this->predictionService->analyse($absolutePath);
            $result = $this->predictionService->present($analysis);

            $plot = $request->integer('plot_id') ? \App\Models\Plot::find($request->integer('plot_id')) : null;
            $farm = $plot?->farm;

            if ($plot !== null && ($user === null || (int) $plot->user_id !== (int) $user->id)) {
                abort(403, 'You do not have access to this plot.');
            }

            if ($farm === null && $user !== null && $request->filled('farm_id')) {
                $farm = \App\Models\Farm::whereKey($request->integer('farm_id'))->where('user_id', $user->id)->first();

                if ($farm === null) {
                    abort(403, 'You do not have access to this farm.');
                }
            }

            if ($user === null) {
                $farm = null;
            }

            $followUp = $request->filled('follow_up_of_id')
                ? Prediction::whereKey($request->integer('follow_up_of_id'))->first()
                : null;

            if ($followUp !== null && ($user === null || (int) $followUp->user_id !== (int) $user->id)) {
                abort(403, 'You do not have access to this analysis.');
            }

            $prediction = Prediction::create([
                'user_id' => $user?->id,
                'farm_id' => $farm?->id,
                'plot_id' => $plot?->id,
                'follow_up_of_id' => $followUp?->id,
                'image_path' => $path,
                'predicted_class' => $result['class'],
                'crop_name' => $result['crop'] !== '' ? $result['crop'] : null,
                'disease_name' => $result['disease'] !== '' ? $result['disease'] : null,
                'confidence' => $result['confidence'],
                'status' => $result['status'],
                'top_predictions' => $result['top_predictions'],
                'analysis' => $analysis,
                'latitude' => $request->input('latitude') ?? $farm?->latitude,
                'longitude' => $request->input('longitude') ?? $farm?->longitude,
            ]);

            return response()->json([
                'success' => true,
                'message' => __('diseases.messages.prediction_ok'),
                'data' => [
                    'id' => $prediction->id,
                    'image_url' => $this->imageUrl($prediction),
                    'image_path' => '/storage/'.ltrim($prediction->image_path, '/'),
                    ...$result,
                    'created_at' => $prediction->created_at,
                ],
            ], 201);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);

            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Prediction failed. '.($exception->getMessage() ?: 'Check the model, storage and runtime.'),
                'error' => config('app.debug') ? $exception->getMessage() : null,
            ], 500);
        }
    }

    public function index(Request $request): JsonResponse
    {
        $query = Prediction::query()->latest();

        if ($user = $this->currentUser($request)) {
            $query->where('user_id', $user->id);
        }

        $predictions = $query
            ->paginate(12)
            ->through(fn (Prediction $prediction) => $this->presentPrediction($prediction));

        return response()->json(['success' => true, 'data' => $predictions]);
    }

    /**
     * Full result for one stored prediction, rendered in the requested
     * language (?lang=xx or Accept-Language). The frontend calls this when the
     * user switches language so the result text changes with it.
     */
    public function show(Request $request, Prediction $prediction): JsonResponse
    {
        $this->authorizePrediction($request, $prediction);

        $result = $this->predictionService->present($this->analysisFor($prediction));

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $prediction->id,
                'image_url' => $this->imageUrl($prediction),
                'image_path' => '/storage/'.ltrim($prediction->image_path, '/'),
                ...$result,
                'created_at' => $prediction->created_at,
            ],
        ]);
    }

    /**
     * Stream a stored scan from the private storage disk. This works even when
     * the web server does not expose /storage or when deployments move hosts.
     */
    public function image(Request $request, Prediction $prediction): mixed
    {
        $this->authorizePrediction($request, $prediction);

        $disk = Storage::disk('public');

        if (! $disk->exists($prediction->image_path)) {
            return response()->json([
                'success' => false,
                'message' => 'The image for this analysis is no longer available.',
            ], 404);
        }

        return response()->file($disk->path($prediction->image_path), [
            'Cache-Control' => 'public, max-age=86400',
            'Content-Type' => $disk->mimeType($prediction->image_path) ?: 'image/jpeg',
        ]);
    }

    /**
     * Rows saved before the AI vision check have no stored analysis; rebuild a
     * compatible one from their columns.
     *
     * @return array<string, mixed>
     */
    private function analysisFor(Prediction $prediction): array
    {
        if (is_array($prediction->analysis) && $prediction->analysis !== []) {
            return $prediction->analysis;
        }

        $status = $prediction->status === 'inconclusive' ? 'low_confidence' : (string) $prediction->status;

        $top = collect($prediction->top_predictions ?? [])
            ->filter(fn (mixed $item) => is_array($item) && ! empty($item['class']))
            ->map(fn (array $item) => [
                'class' => (string) $item['class'],
                'name' => null,
                'confidence' => (float) ($item['confidence'] ?? 0),
                'source' => 'model',
            ])
            ->values()
            ->all();

        return [
            'version' => 1,
            'status' => $status,
            'primary' => [
                'source' => 'model',
                'class' => $prediction->predicted_class,
                'name' => null,
                'confidence' => (float) $prediction->confidence,
            ],
            'top' => $top,
            'agreement' => null,
            'crop_support' => null,
            'cnn' => ['class' => $prediction->predicted_class, 'confidence' => (float) $prediction->confidence],
            'meta' => [],
            'vision_state' => 'disabled',
            'vision' => null,
        ];
    }

    private function presentPrediction(Prediction $prediction, bool $withDetails = false): array
    {
        $hasModelClass = $prediction->predicted_class !== null
            && ! in_array($prediction->status, ['no_leaf', 'unsupported_crop'], true);

        $description = $hasModelClass
            ? $this->predictionService->describeClass($prediction->predicted_class)
            : ['crop' => '', 'disease' => $this->predictionService->statusLabel((string) $prediction->status)];

        $data = [
            'id' => $prediction->id,
            'class' => $hasModelClass ? $prediction->predicted_class : null,
            'image_url' => $this->imageUrl($prediction),
            'image_path' => '/storage/'.ltrim($prediction->image_path, '/'),
            'crop' => $description['crop'],
            'disease' => $description['disease'],
            'confidence' => (float) $prediction->confidence,
            'status' => $prediction->status,
            'status_label' => $this->predictionService->statusLabel($prediction->status),
            'created_at' => $prediction->created_at,
        ];

        if ($withDetails) {
            $data['top_predictions'] = collect($prediction->top_predictions ?? [])
                ->map(function (mixed $item): mixed {
                    if (! is_array($item)) {
                        return $item;
                    }

                    $class = (string) ($item['class'] ?? '');

                    if ($class === '') {
                        return $item;
                    }

                    $description = $this->predictionService->describeClass($class);

                    return array_merge($item, [
                        'crop' => $description['crop'],
                        'disease' => $description['disease'],
                    ]);
                })
                ->values()
                ->all();
        }

        return $data;
    }

    private function imageUrl(Prediction $prediction): string
    {
        return url('/api/predictions/'.$prediction->id.'/image');
    }

    private function currentUser(Request $request): ?\App\Models\User
    {
        return $request->user() ?? auth('sanctum')->user();
    }

    private function authorizePrediction(Request $request, Prediction $prediction): void
    {
        $user = $this->currentUser($request);

        if ($prediction->user_id !== null && $user !== null && (int) $prediction->user_id !== (int) $user->id) {
            abort(403, 'You do not have access to this analysis.');
        }
    }
}
