<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('activeSubscription.plan');

        return response()->json([
            'success' => true,
            'data' => [
                'current' => $user->activeSubscription,
                'history' => $user->subscriptions()
                    ->with('plan')
                    ->latest()
                    ->limit(10)
                    ->get(),
            ],
        ]);
    }

    /**
     * Manual demo checkout. Replace this with Razorpay/Stripe webhooks later.
     */
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan_code' => ['required', 'string', 'exists:plans,code'],
            'provider' => ['nullable', 'string', 'in:manual,demo'],
        ]);

        $plan = Plan::where('code', $validated['plan_code'])->where('is_active', true)->firstOrFail();
        $user = $request->user();

        $subscription = DB::transaction(function () use ($user, $plan, $validated) {
            $user->subscriptions()->active()->update([
                'status' => 'canceled',
                'ends_at' => now(),
            ]);

            return $user->subscriptions()->create([
                'plan_id' => $plan->id,
                'status' => 'active',
                'provider' => $validated['provider'] ?? 'manual',
                'starts_at' => now(),
                'ends_at' => now()->addDays(30),
                'meta' => ['demo_checkout' => true],
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => $plan->name.' activated for 30 days (demo mode).',
            'data' => $subscription->load('plan'),
        ], 201);
    }

    public function cancel(Request $request): JsonResponse
    {
        $subscription = $request->user()->activeSubscription;

        if ($subscription === null) {
            return response()->json(['success' => false, 'message' => 'No active subscription.'], 422);
        }

        $subscription->update(['status' => 'canceled', 'ends_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled. You can keep using the free plan.',
            'data' => $subscription->fresh(),
        ]);
    }
}
