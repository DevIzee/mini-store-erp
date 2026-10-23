<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // insertOrIgnore — idempotent : peut être relancé sans erreur
        DB::table('permissions')->insertOrIgnore($this->permissions());
    }

    /**
     * Les libellés affichés vivent dans lang/{fr,en}/permissions.php (i18n),
     * jamais en base. Le groupe est le préfixe du nom (items.read → items).
     */
    private function permissions(): array
    {
        $names = [
            // Articles (Item)
            'items.read', 'items.create', 'items.update', 'items.delete',
            'items.import', 'items.export',

            // Clients
            'customers.read', 'customers.create', 'customers.update', 'customers.delete',
            'customers.import', 'customers.export',

            // Fournisseurs
            'suppliers.read', 'suppliers.create', 'suppliers.update', 'suppliers.delete',
            'suppliers.import', 'suppliers.export',

            // Ventes
            'sales.create', 'sales.read', 'sales.export',

            // Proformas
            'proformas.create', 'proformas.read', 'proformas.delete', 'proformas.convert',

            // Bons de commande
            'purchase_orders.create', 'purchase_orders.read',
            'purchase_orders.update', 'purchase_orders.delete',

            // Stock
            'stock.read', 'stock.material_receipt', 'stock.material_issue',
            'stock.material_transfer', 'stock.reconciliation',

            // Analytiques
            'analytics.read',

            // Utilisateurs & rôles
            'users.read', 'users.create', 'users.update', 'users.delete',
            'roles.read', 'roles.update',

            // Entrepôts
            'warehouses.read', 'warehouses.create', 'warehouses.update',

            // Organisation, exercice fiscal, taxes
            'organisation.settings',
            'fiscal_years.manage',
            'taxes.manage',

            // Alertes
            'alerts.read', 'alerts.dismiss',
        ];

        return array_map(fn (string $name) => [
            'name' => $name,
            'permission_group' => Str::before($name, '.'),
        ], $names);
    }
}
