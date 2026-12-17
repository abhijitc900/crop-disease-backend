<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\User;

class PlanLimitService
{
    public function activePlan(?User $user): ?Plan
    {
        if ($user === null) {
            return null;
        }

        return $user->activeSubscription()->with('plan')->first()?->plan;
    }

    public function ensureCanScan(?User $user): void
    {
        $plan = $this->activePlan($user);

        if ($plan === null || $plan->scan_limit === null) {
            return;
        }

        $used = $user->predictions()
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        if ($used >= $plan->scan_limit) {
            abort(422, "Your {$plan->name} plan allows {$plan->scan_limit} scans per month. Upgrade your plan to continue.");
        }
    }

    public function ensureCanAddFarm(?User $user): void
    {
        $plan = $this->activePlan($user);

        if ($plan === null || $plan->farm_limit === null) {
            return;
        }

        if ($user->farms()->count() >= $plan->farm_limit) {
            abort(422, "Your {$plan->name} plan allows {$plan->farm_limit} farm(s). Upgrade your plan to add another farm.");
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function usage(?User $user): array
    {
        if ($user === null) {
            return ['plan' => null, 'scans' => null, 'farms' => null];
        }

        $plan = $this->activePlan($user);

        return [
            'plan' => $plan?->code,
            'scans' => [
                'used' => $user->predictions()->where('created_at', '>=', now()->startOfMonth())->count(),
                'limit' => $plan?->scan_limit,
            ],
            'farms' => [
                'used' => $user->farms()->count(),
                'limit' => $plan?->farm_limit,
            ],
        ];
    }
}
