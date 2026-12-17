<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;

class PlanController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function show(Plan $plan): JsonResponse
    {
        abort_unless($plan->is_active, 404);

        return response()->json(['success' => true, 'data' => $plan]);
    }
}
