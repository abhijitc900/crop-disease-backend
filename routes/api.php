<?php

use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CropDiseaseController;
use App\Http\Controllers\Api\DiagnosticsController;
use App\Http\Controllers\Api\FarmController;
use App\Http\Controllers\Api\OutbreakController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\PlotController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\TreatmentTaskController;
use App\Http\Controllers\Api\WeatherController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'success' => true,
    'message' => 'Crop Disease API is running',
]));

Route::get('/locales', fn () => response()->json([
    'success' => true,
    'data' => [
        'default' => config('locales.default'),
        'supported' => config('locales.supported'),
        'names' => config('locales.names'),
        'rtl' => config('locales.rtl'),
    ],
]));

Route::get('/model-status', [CropDiseaseController::class, 'modelStatus']);
Route::get('/diagnostics', DiagnosticsController::class);
Route::get('/weather', WeatherController::class)->middleware('throttle:60,1');
Route::get('/outbreaks', [OutbreakController::class, 'index'])->middleware('throttle:60,1');
Route::get('/plans', [PlanController::class, 'index']);
Route::get('/plans/{plan:code}', [PlanController::class, 'show']);

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/auth/demo', [AuthController::class, 'demo'])->middleware('throttle:10,1');

Route::post('/predict', [CropDiseaseController::class, 'predict'])->middleware('throttle:20,1');
Route::get('/predictions', [CropDiseaseController::class, 'index']);
Route::get('/predictions/{prediction}/image', [CropDiseaseController::class, 'image']);
Route::get('/predictions/{prediction}', [CropDiseaseController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::apiResource('farms', FarmController::class)->except(['create', 'edit']);
    Route::apiResource('plots', PlotController::class)->except(['create', 'edit']);

    Route::get('/tasks', [TreatmentTaskController::class, 'index']);
    Route::post('/tasks/from-prediction', [TreatmentTaskController::class, 'fromPrediction']);
    Route::post('/tasks', [TreatmentTaskController::class, 'store']);
    Route::patch('/tasks/{task}', [TreatmentTaskController::class, 'update']);
    Route::post('/tasks/{task}/complete', [TreatmentTaskController::class, 'complete']);
    Route::delete('/tasks/{task}', [TreatmentTaskController::class, 'destroy']);

    Route::get('/reports/summary', [ReportController::class, 'summary']);
    Route::get('/reports/download', [ReportController::class, 'download']);

    Route::get('/subscription', [SubscriptionController::class, 'index']);
    Route::post('/subscription', [SubscriptionController::class, 'subscribe']);
    Route::delete('/subscription', [SubscriptionController::class, 'cancel']);

    Route::get('/alerts', [AlertController::class, 'index']);
    Route::post('/alerts/generate', [AlertController::class, 'generate']);
    Route::post('/alerts/read-all', [AlertController::class, 'markAllRead']);
    Route::post('/alerts/{alert}/read', [AlertController::class, 'markRead']);
    Route::get('/alert-subscriptions', [AlertController::class, 'subscriptions']);
    Route::post('/alert-subscriptions', [AlertController::class, 'storeSubscription']);
    Route::patch('/alert-subscriptions/{alertSubscription}', [AlertController::class, 'updateSubscription']);
    Route::delete('/alert-subscriptions/{alertSubscription}', [AlertController::class, 'destroySubscription']);
});
