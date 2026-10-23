<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // 1. Permissions globales — pas de dépendance tenant
            PermissionSeeder::class,

            // 2. Plans d'abonnement — catalogue global de la plateforme
            PlanSeeder::class,

            // 3. Organisation de test + rôles + utilisateurs + abonnement
            //    Dépend de : PermissionSeeder, PlanSeeder
            OrganisationSeeder::class,
        ]);
    }
}
