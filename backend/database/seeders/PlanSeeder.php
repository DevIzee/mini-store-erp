<?php

namespace Database\Seeders;

use App\Modules\Core\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotent : peut être relancé sans créer de doublons.
        foreach ($this->plans() as $plan) {
            Plan::updateOrCreate(['name' => $plan['name']], $plan);
        }
    }

    private function plans(): array
    {
        return [
            [
                'name' => 'Starter',
                'description' => 'Pour une petite boutique',
                'price_monthly' => 10000,
                'price_yearly' => 100000,
                'currency_code' => 'XOF',
                'limits' => ['max_users' => 3, 'max_warehouses' => 1],
                'features' => ['print_formats' => ['thermal', 'standard']],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Pro',
                'description' => 'Pour une PME avec plusieurs points de vente',
                'price_monthly' => 25000,
                'price_yearly' => 250000,
                'currency_code' => 'XOF',
                'limits' => ['max_users' => 10, 'max_warehouses' => 3],
                'features' => ['print_formats' => ['thermal', 'standard', 'double']],
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Enterprise',
                'description' => 'Sans limite',
                'price_monthly' => 60000,
                'price_yearly' => 600000,
                'currency_code' => 'XOF',
                'limits' => null,   // absent = illimité
                'features' => ['print_formats' => ['thermal', 'standard', 'double']],
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];
    }
}
