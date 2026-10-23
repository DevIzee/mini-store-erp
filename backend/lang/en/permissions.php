<?php

// Permission labels keyed by name (e.g. __('permissions.items.read')).
return [
    'groups' => [
        'items' => 'Items',
        'customers' => 'Customers',
        'suppliers' => 'Suppliers',
        'sales' => 'Sales',
        'proformas' => 'Proformas',
        'purchase_orders' => 'Purchase orders',
        'stock' => 'Stock',
        'analytics' => 'Analytics',
        'users' => 'Users',
        'roles' => 'Roles',
        'warehouses' => 'Warehouses',
        'organisation' => 'Organisation',
        'fiscal_years' => 'Fiscal years',
        'taxes' => 'Taxes',
        'alerts' => 'Alerts',
    ],

    'items' => [
        'read' => 'View items',
        'create' => 'Create an item',
        'update' => 'Edit an item',
        'delete' => 'Delete an item',
        'import' => 'Import items (CSV)',
        'export' => 'Export items (CSV)',
    ],
    'customers' => [
        'read' => 'View customers',
        'create' => 'Create a customer',
        'update' => 'Edit a customer',
        'delete' => 'Delete a customer',
        'import' => 'Import customers (CSV)',
        'export' => 'Export customers (CSV)',
    ],
    'suppliers' => [
        'read' => 'View suppliers',
        'create' => 'Create a supplier',
        'update' => 'Edit a supplier',
        'delete' => 'Delete a supplier',
        'import' => 'Import suppliers (CSV)',
        'export' => 'Export suppliers (CSV)',
    ],
    'sales' => [
        'create' => 'Create a sale',
        'read' => 'View sales',
        'export' => 'Export sales (CSV)',
    ],
    'proformas' => [
        'create' => 'Create a proforma',
        'read' => 'View proformas',
        'delete' => 'Delete a proforma',
        'convert' => 'Convert a proforma into a sale',
    ],
    'purchase_orders' => [
        'create' => 'Create a purchase order',
        'read' => 'View purchase orders',
        'update' => 'Edit a purchase order',
        'delete' => 'Delete a purchase order',
    ],
    'stock' => [
        'read' => 'View stock levels',
        'material_receipt' => 'Create a stock receipt',
        'material_issue' => 'Create a stock issue',
        'material_transfer' => 'Create a transfer between warehouses',
        'reconciliation' => 'Stock reconciliation',
    ],
    'analytics' => [
        'read' => 'Access reports and statistics',
    ],
    'users' => [
        'read' => 'View users',
        'create' => 'Create a user',
        'update' => 'Edit a user',
        'delete' => 'Deactivate a user',
    ],
    'roles' => [
        'read' => 'View roles',
        'update' => "Edit a role's permissions",
    ],
    'warehouses' => [
        'read' => 'View warehouses',
        'create' => 'Create a warehouse',
        'update' => 'Edit a warehouse',
    ],
    'organisation' => [
        'settings' => 'Edit organisation settings',
    ],
    'fiscal_years' => [
        'manage' => 'Open / close a fiscal year',
    ],
    'taxes' => [
        'manage' => 'Manage taxes and tax types',
    ],
    'alerts' => [
        'read' => 'View low-stock alerts',
        'dismiss' => 'Mark an alert as read',
    ],
];
