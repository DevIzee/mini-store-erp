<?php

// Libellés des permissions, indexés par nom (ex. __('permissions.items.read')).
return [
    'groups' => [
        'items' => 'Articles',
        'customers' => 'Clients',
        'suppliers' => 'Fournisseurs',
        'sales' => 'Ventes',
        'proformas' => 'Proformas',
        'purchase_orders' => 'Bons de commande',
        'stock' => 'Stock',
        'analytics' => 'Analytiques',
        'users' => 'Utilisateurs',
        'roles' => 'Rôles',
        'warehouses' => 'Entrepôts',
        'organisation' => 'Organisation',
        'fiscal_years' => 'Exercices fiscaux',
        'taxes' => 'Taxes',
        'alerts' => 'Alertes',
    ],

    'items' => [
        'read' => 'Voir les articles',
        'create' => 'Créer un article',
        'update' => 'Modifier un article',
        'delete' => 'Supprimer un article',
        'import' => 'Importer des articles (CSV)',
        'export' => 'Exporter des articles (CSV)',
    ],
    'customers' => [
        'read' => 'Voir les clients',
        'create' => 'Créer un client',
        'update' => 'Modifier un client',
        'delete' => 'Supprimer un client',
        'import' => 'Importer des clients (CSV)',
        'export' => 'Exporter des clients (CSV)',
    ],
    'suppliers' => [
        'read' => 'Voir les fournisseurs',
        'create' => 'Créer un fournisseur',
        'update' => 'Modifier un fournisseur',
        'delete' => 'Supprimer un fournisseur',
        'import' => 'Importer des fournisseurs (CSV)',
        'export' => 'Exporter des fournisseurs (CSV)',
    ],
    'sales' => [
        'create' => 'Créer une vente',
        'read' => 'Voir les ventes',
        'export' => 'Exporter les ventes (CSV)',
    ],
    'proformas' => [
        'create' => 'Créer un proforma',
        'read' => 'Voir les proformas',
        'delete' => 'Supprimer un proforma',
        'convert' => 'Convertir un proforma en vente',
    ],
    'purchase_orders' => [
        'create' => 'Créer un bon de commande',
        'read' => 'Voir les bons de commande',
        'update' => 'Modifier un bon de commande',
        'delete' => 'Supprimer un bon de commande',
    ],
    'stock' => [
        'read' => 'Voir les niveaux de stock',
        'material_receipt' => 'Créer une entrée de stock',
        'material_issue' => 'Créer une sortie de stock',
        'material_transfer' => 'Créer un transfert entre entrepôts',
        'reconciliation' => 'Réconciliation de stock',
    ],
    'analytics' => [
        'read' => 'Accéder aux rapports et statistiques',
    ],
    'users' => [
        'read' => 'Voir les utilisateurs',
        'create' => 'Créer un utilisateur',
        'update' => 'Modifier un utilisateur',
        'delete' => 'Désactiver un utilisateur',
    ],
    'roles' => [
        'read' => 'Voir les rôles',
        'update' => "Modifier les permissions d'un rôle",
    ],
    'warehouses' => [
        'read' => 'Voir les entrepôts',
        'create' => 'Créer un entrepôt',
        'update' => 'Modifier un entrepôt',
    ],
    'organisation' => [
        'settings' => "Modifier les paramètres de l'organisation",
    ],
    'fiscal_years' => [
        'manage' => 'Ouvrir / fermer un exercice fiscal',
    ],
    'taxes' => [
        'manage' => 'Gérer les taxes et types de taxe',
    ],
    'alerts' => [
        'read' => 'Voir les alertes de stock bas',
        'dismiss' => 'Marquer une alerte comme lue',
    ],
];
