---
updated: 2026-12-04
verified: 2026-12-04
---
Chaque module a un rôle précis et des frontières claires. Cette page liste les modules, ce qu'ils contiennent, de qui ils dépendent, et ce que l'on peut ou non y mettre.

## La règle entre modules

Un module peut utiliser les modèles d'un module **dont il dépend**, jamais l'inverse.

```php title="Autorisé : Ventes dépend de Catalogue, Tiers et Core"
use App\Modules\Catalogue\Models\Item;
use App\Modules\Tiers\Models\Customer;
use App\Modules\Core\Models\Warehouse;
```

```php title="Interdit : Catalogue ne dépend pas de Ventes"
use App\Modules\Ventes\Models\Sale; // dans un fichier de Catalogue
```

Rien ne contrôle cette règle automatiquement : elle se vérifie à la relecture du code. Les dépendances vont toutes vers `Core`, puis vers `Catalogue` et `Tiers`.

## Vue d'ensemble

| Module | Rôle | Dépend de | Tables principales | État |
|---|---|---|---|---|
| Core | Socle : organisations, utilisateurs, rôles, permissions, entrepôts, taxes, abonnements, numérotation, exercices, devises | rien | `organisations`, `users`, `roles`, `permissions`, `warehouses`, `taxes`, `fiscal_years`, `document_sequences`, `plans`, `subscriptions`, `currencies` | Codé et testé |
| Catalogue | Articles (produits et services), groupes, unités, stock par entrepôt | Core | `items`, `item_groups`, `unit_of_measures`, `item_stocks` | Conçu |
| Tiers | Clients et fournisseurs | Core | `customers`, `suppliers` | Conçu |
| Ventes | Ventes, proformas, bons de livraison | Core, Catalogue, Tiers | `sales`, `sale_lines`, `proformas`, `proforma_lines`, `delivery_notes` et les tables de totaux de TVA | Conçu |
| Achats | Bons de commande fournisseur | Core, Catalogue, Tiers | `purchase_orders`, `purchase_order_lines` | Conçu |
| Stock | Entrées, sorties, transferts, réconciliation, alertes de stock bas | Core, Catalogue | `stock_entries`, `stock_reconciliations`, `stock_alerts` et leurs lignes | Conçu |
| Analytics | Les neuf rapports, en lecture seule | Ventes, Stock | aucune table propre | Conçu |
| ImportExport | Import et export CSV | Core, Catalogue, Tiers | `import_jobs` | Conçu |

Les journaux d'audit (`activity_logs`, `sales_logs`, `permission_logs`, `access_logs`) reçoivent des événements de tous les modules. Le module qui les héberge n'est pas encore tranché : la proposition est de les placer dans `Core`, qui écrit déjà les connexions, les rôles et les utilisateurs.

## Le module Core

:::critical Module sensible
Une erreur dans `Core` casse tout : la connexion, l'isolation entre organisations, les permissions, la numérotation des documents. Tout changement exige des tests, y compris le test d'isolation entre deux organisations.
:::

**Rôle.** Fournir ce dont tous les autres modules ont besoin : qui est connecté, à quelle organisation il appartient, ce qu'il a le droit de faire, dans quelle période on écrit, et comment on numérote et on arrondit.

**Ce qu'il expose :**

| Élément | Où | À quoi il sert |
|---|---|---|
| `BelongsToTenant` | `Traits/` | Filtre automatique par organisation, à ajouter à tout modèle métier |
| `SetTenantContext` | `Http/Middleware/` | Lit l'organisation en session et la rend disponible à la requête |
| `CheckFiscalYear` | `Http/Middleware/` | Refuse l'écriture financière sans exercice ouvert (voir [Exercice fiscal](page:rules/fiscal-year)) |
| `SetLocale` | `Http/Middleware/` | Fixe la langue de la réponse |
| `ApiResponse` | `Http/Responses/` | Construit les enveloppes de succès et d'erreur |
| `DocumentNumberingService` | `Services/` | Donne le prochain numéro de document (voir [Numérotation](page:rules/numbering)) |
| `Money` | `Services/` | Arrondit et calcule les montants (voir [Devise et arrondis](page:rules/currency-rounding)) |
| `AuthController` | `Http/Controllers/` | Connexion, déconnexion, utilisateur courant |

**Routes.** La connexion (`POST /api/v1/auth/login`) est publique ; la déconnexion et `GET /api/v1/auth/me` demandent d'être connecté. Les routes du module, protégées par la connexion et le contexte d'organisation, seront ajoutées à `app/Modules/Core/routes.php` : ce fichier est aujourd'hui vide.

**Ce qu'il ne doit jamais contenir.** Aucune règle métier propre aux ventes, au stock ou aux achats : elle va dans le module concerné. Et aucun module ne doit écrire directement dans `document_sequences` : on passe par `DocumentNumberingService`.

**Où le modifier.** Un nouveau modèle de `Core` : `Models/`, avec `BelongsToTenant` s'il appartient à une organisation. Un nouveau message : `lang/en/` et `lang/fr/`. Une nouvelle règle de permission : voir [Ajouter une fonctionnalité](page:dev/add-feature).

## Créer un nouveau module

1. Créez `app/Modules/{Module}/` avec les sous-dossiers nécessaires (voir [Structure du dépôt](page:architecture/repo-structure)).
2. Ajoutez un fichier `routes.php` au module, et incluez-le dans `backend/routes/api.php` (une ligne est déjà prévue, en commentaire, pour chaque module à venir).
3. Ajoutez `BelongsToTenant` à ses modèles, puis des tests qui créent **deux organisations**.
4. Vérifiez que le module n'importe que des modules dont il dépend.
