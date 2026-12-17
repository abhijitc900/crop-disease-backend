<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'code' => 'free',
                'name' => 'Free demo',
                'price_monthly' => 0,
                'scan_limit' => 10,
                'farm_limit' => 1,
                'report_limit' => 1,
                'features' => ['10 scans / month', '1 farm', 'Basic weather risk', 'Treatment calendar'],
                'sort_order' => 1,
            ],
            [
                'code' => 'kisan',
                'name' => 'Kisan',
                'price_monthly' => 149,
                'scan_limit' => 100,
                'farm_limit' => 3,
                'report_limit' => null,
                'features' => ['100 scans / month', '3 farms', 'Weather disease alerts', 'Monthly PDF/CSV reports', 'Outbreak map'],
                'sort_order' => 2,
            ],
            [
                'code' => 'vyapari',
                'name' => 'Vyapari',
                'price_monthly' => 499,
                'scan_limit' => 500,
                'farm_limit' => 10,
                'report_limit' => null,
                'features' => ['500 scans / month', '10 farms', 'Priority advisory', 'Outbreak intelligence', 'Multi-plot tracking'],
                'sort_order' => 3,
            ],
            [
                'code' => 'enterprise',
                'name' => 'FPO / Enterprise',
                'price_monthly' => 1999,
                'scan_limit' => null,
                'farm_limit' => null,
                'report_limit' => null,
                'features' => ['Unlimited scans', 'Unlimited farms', 'API access', 'Field officer accounts', 'Custom advisory'],
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['code' => $plan['code']], $plan + ['currency' => 'INR', 'is_active' => true]);
        }
    }
}
