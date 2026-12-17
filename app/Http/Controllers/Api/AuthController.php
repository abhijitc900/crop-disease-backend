<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Models\Plan;
use App\Models\Plot;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PlanLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(private readonly PlanLimitService $limits) {}

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'locale' => ['nullable', 'string', 'in:'.implode(',', config('locales.supported'))],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower($validated['email']),
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'locale' => $validated['locale'] ?? config('locales.default'),
            ]);

            $this->startTrial($user, 14);

            return $user;
        });

        return $this->authResponse($user, 'Account created.', 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.Str::lower($validated['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 8)) {
            return response()->json([
                'success' => false,
                'message' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ], 429);
        }

        $user = User::where('email', Str::lower($validated['email']))->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($key, 60);

            return response()->json([
                'success' => false,
                'message' => 'The email or password is incorrect.',
            ], 422);
        }

        RateLimiter::clear($key);

        return $this->authResponse($user, 'Logged in.');
    }

    public function demo(Request $request): JsonResponse
    {
        $request->validate([
            'locale' => ['nullable', 'string', 'in:'.implode(',', config('locales.supported'))],
        ]);

        $user = DB::transaction(function () use ($request) {
            $suffix = Str::lower(Str::random(8));
            $user = User::create([
                'name' => 'Demo Farmer',
                'email' => "demo-{$suffix}@example.com",
                'password' => Str::random(32),
                'role' => 'farmer',
                'locale' => $request->input('locale', config('locales.default')),
            ]);

            $farm = Farm::create([
                'user_id' => $user->id,
                'name' => 'Demo Farm',
                'village' => 'Demo Village',
                'district' => 'Demo District',
                'state' => 'Maharashtra',
                'latitude' => 19.0760,
                'longitude' => 72.8777,
                'total_area' => 2,
                'area_unit' => 'acre',
                'soil_type' => 'loam',
                'irrigation_type' => 'drip',
            ]);

            Plot::create([
                'farm_id' => $farm->id,
                'user_id' => $user->id,
                'name' => 'Demo Tomato Plot',
                'crop' => 'tomato',
                'variety' => 'Local',
                'area' => 1,
                'area_unit' => 'acre',
                'planting_date' => now()->subDays(30)->toDateString(),
                'expected_harvest_date' => now()->addDays(45)->toDateString(),
            ]);

            $this->startTrial($user, 7);

            return $user;
        });

        return $this->authResponse($user, 'Demo account ready.', 201);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->userPayload($request->user()),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'locale' => ['sometimes', 'string', 'in:'.implode(',', config('locales.supported'))],
            'village' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
        ]);

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated.',
            'data' => $this->userPayload($user->fresh()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['success' => true, 'message' => 'Logged out.']);
    }

    private function authResponse(User $user, string $message, int $status = 200): JsonResponse
    {
        $token = $user->createToken('mobile-web')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'token' => $token,
                'user' => $this->userPayload($user),
            ],
        ], $status);
    }

    /**
     * @return array<string, mixed>
     */
    private function userPayload(User $user): array
    {
        $user->loadCount(['farms', 'plots', 'predictions']);
        $user->load('activeSubscription.plan');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'locale' => $user->locale,
            'village' => $user->village,
            'district' => $user->district,
            'state' => $user->state,
            'counts' => [
                'farms' => $user->farms_count,
                'plots' => $user->plots_count,
                'scans' => $user->predictions_count,
            ],
            'usage' => $this->limits->usage($user),
            'subscription' => $user->activeSubscription === null ? null : [
                'code' => $user->activeSubscription->plan->code,
                'name' => $user->activeSubscription->plan->name,
                'status' => $user->activeSubscription->status,
                'ends_at' => $user->activeSubscription->ends_at,
                'trial_ends_at' => $user->activeSubscription->trial_ends_at,
                'features' => $user->activeSubscription->plan->features,
            ],
            'created_at' => $user->created_at,
        ];
    }

    private function startTrial(User $user, int $days): void
    {
        $plan = Plan::where('code', 'free')->first() ?? Plan::orderBy('sort_order')->first();

        if ($plan === null) {
            return;
        }

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'provider' => 'demo',
            'starts_at' => now(),
            'ends_at' => now()->addDays($days),
            'trial_ends_at' => now()->addDays($days),
            'meta' => ['source' => 'signup_demo'],
        ]);
    }
}
