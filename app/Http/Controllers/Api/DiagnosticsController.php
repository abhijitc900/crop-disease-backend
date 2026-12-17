<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Prediction;
use App\Services\AI\DiseasePredictionService;
use App\Services\AI\OnnxModelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class DiagnosticsController extends Controller
{
    public function __invoke(DiseasePredictionService $prediction, OnnxModelService $onnx): JsonResponse
    {
        $modelPath = (string) config('ai.model_path');
        $classesPath = (string) config('ai.classes_path');
        $ffiSetting = (string) ini_get('ffi.enable');
        $ffiLoaded = extension_loaded('ffi');
        $ffiUsable = $onnx->ffiUsable();
        $modelReady = $prediction->isReady();
        $visionReady = $prediction->visionReady();

        $storageLink = public_path('storage');
        $storageLinkOk = is_link($storageLink)
            && realpath($storageLink) === realpath(storage_path('app/public'));

        $missingImages = Prediction::query()
            ->latest()
            ->limit(500)
            ->pluck('image_path')
            ->filter(fn (string $path) => ! is_file(storage_path('app/public/'.ltrim($path, '/'))))
            ->count();

        $database = 'ok';
        try {
            DB::connection()->getPdo();
        } catch (Throwable $exception) {
            $database = 'error: '.$exception->getMessage();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'locale' => app()->getLocale(),
                'ffi' => [
                    'loaded' => $ffiLoaded,
                    'setting' => $ffiSetting !== '' ? $ffiSetting : 'not set',
                    'usable' => $ffiUsable,
                    'hint' => $ffiUsable
                        ? null
                        : 'Set ffi.enable=On in php.ini and restart PHP, or run the API with: bash scripts/serve.sh',
                ],
                'gd' => extension_loaded('gd'),
                'model' => [
                    'ready' => $modelReady,
                    'unavailable_reason' => $modelReady ? null : $onnx->unavailableReason(),
                    'graph' => is_file($modelPath),
                    'weights' => is_file($modelPath.'.data'),
                    'classes_file' => is_file($classesPath),
                    'graph_size' => is_file($modelPath) ? filesize($modelPath) : 0,
                    'weights_size' => is_file($modelPath.'.data') ? filesize($modelPath.'.data') : 0,
                ],
                'vision' => [
                    'ready' => $visionReady,
                    'provider' => (string) config('ai.vision.provider'),
                    'model' => (string) config('ai.vision.'.config('ai.vision.provider').'.model'),
                    'hint' => $visionReady
                        ? null
                        : 'Set ANTHROPIC_API_KEY (or GEMINI_API_KEY with AI_VISION_PROVIDER=gemini) in .env, then run php artisan config:clear.',
                ],
                'analysis_mode' => $modelReady
                    ? ($visionReady ? 'local_model+vision' : 'local_model')
                    : ($visionReady ? 'vision_only_fallback' : 'unavailable'),
                'storage' => [
                    'predictions_writable' => is_writable(storage_path('app/public')),
                    'models_readable' => is_readable($modelPath),
                    'public_link' => $storageLinkOk,
                    'public_link_target' => is_link($storageLink) ? readlink($storageLink) : null,
                    'missing_images' => $missingImages,
                ],
                'database' => $database,
                'urls' => [
                    'app' => config('app.url'),
                    'frontend' => env('FRONTEND_URL', 'http://localhost:5173'),
                ],
                'locales' => [
                    'default' => config('locales.default'),
                    'supported' => config('locales.supported'),
                    'names' => config('locales.names'),
                ],
            ],
        ]);
    }
}
