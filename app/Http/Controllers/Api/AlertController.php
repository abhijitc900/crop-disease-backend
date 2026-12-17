<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\AlertSubscription;
use App\Services\WeatherAlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->alerts()->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->boolean('unread')) {
            $query->unread();
        }

        return response()->json([
            'success' => true,
            'data' => $query->paginate(30),
            'unread_count' => $request->user()->alerts()->unread()->count(),
        ]);
    }

    public function generate(Request $request, WeatherAlertService $weatherAlerts): JsonResponse
    {
        $count = 0;

        foreach ($request->user()->farms()->whereNotNull('latitude')->whereNotNull('longitude')->get() as $farm) {
            if ($weatherAlerts->forFarm($farm) !== null) {
                $count++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => $count > 0
                ? "{$count} weather alert(s) generated."
                : 'No alert needed right now, or weather alerts are not enabled for your farms.',
            'generated' => $count,
        ]);
    }

    public function markRead(Request $request, Alert $alert): JsonResponse
    {
        $this->authorizeAlert($request, $alert);
        $alert->update(['read_at' => $alert->read_at ?? now()]);

        return response()->json(['success' => true, 'data' => $alert->fresh()]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->alerts()->unread()->update(['read_at' => now()]);

        return response()->json(['success' => true, 'message' => 'All alerts marked as read.']);
    }

    public function subscriptions(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $request->user()->alertSubscriptions()->with('farm:id,name')->get(),
        ]);
    }

    public function storeSubscription(Request $request): JsonResponse
    {
        $validated = $this->validateSubscription($request);

        if (isset($validated['farm_id'])) {
            abort_unless(
                $request->user()->farms()->whereKey($validated['farm_id'])->exists(),
                403,
                'You do not have access to this farm.'
            );
        }

        $subscription = $request->user()->alertSubscriptions()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Alert settings saved.',
            'data' => $subscription->load('farm:id,name'),
        ], 201);
    }

    public function updateSubscription(Request $request, AlertSubscription $alertSubscription): JsonResponse
    {
        $this->authorizeSubscription($request, $alertSubscription);
        $alertSubscription->update($this->validateSubscription($request, true));

        return response()->json([
            'success' => true,
            'message' => 'Alert settings updated.',
            'data' => $alertSubscription->fresh()->load('farm:id,name'),
        ]);
    }

    public function destroySubscription(Request $request, AlertSubscription $alertSubscription): JsonResponse
    {
        $this->authorizeSubscription($request, $alertSubscription);
        $alertSubscription->delete();

        return response()->json(['success' => true, 'message' => 'Alert preference removed.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSubscription(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'farm_id' => ['nullable', 'integer', 'exists:farms,id'],
            'crop' => ['nullable', 'string', 'max:80'],
            'channel' => ['sometimes', 'string', 'in:in_app,email,sms,whatsapp'],
            'phone' => ['nullable', 'string', 'max:32'],
            'risk_level' => ['sometimes', 'string', 'in:low,medium,high'],
            'enabled' => ['sometimes', 'boolean'],
        ]);
    }

    private function authorizeAlert(Request $request, Alert $alert): void
    {
        abort_unless((int) $alert->user_id === (int) $request->user()->id, 403);
    }

    private function authorizeSubscription(Request $request, AlertSubscription $subscription): void
    {
        abort_unless((int) $subscription->user_id === (int) $request->user()->id, 403);
    }
}
