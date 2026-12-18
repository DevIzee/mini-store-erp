---
updated: 2026-12-04
verified: 2026-12-04
---
La liste des fonctionnalités, avec pour chacune où la trouver dans le code, et celles qui restent à construire.

## Déjà codées (module Core)

Tous les emplacements sont dans `backend/app/Modules/Core/`, sauf mention contraire. Aucune de ces fonctionnalités n'est limitée par un forfait.

| Fonctionnalité | But | Emplacement | Pour en savoir plus |
|---|---|---|---|
| Connexion et session | Authentifier un utilisateur par e-mail ou téléphone | `Http/Controllers/AuthController.php`, `Http/Requests/LoginRequest.php` | [Back-end](page:dev/backend) |
| Isolation par organisation | Chaque organisation ne voit que ses données | `Traits/BelongsToTenant.php`, `Http/Middleware/SetTenantContext.php` | [Base de données](page:architecture/database) |
| Rôles et permissions | Droits atomiques par rôle, personnalisables | `Models/Role.php`, `Models/Permission.php`, `backend/database/seeders/PermissionSeeder.php` | [Back-end](page:dev/backend) |
| Entrepôts | Lieux de stock, avec préfixes de numérotation | `Models/Warehouse.php` | [Numérotation](page:rules/numbering) |
| Taxes | Types de taxe, taux et taxe par défaut | `Models/Tax.php`, `Models/TaxType.php` | [Devise et arrondis](page:rules/currency-rounding) |
| Forfaits et abonnements | Catalogue de forfaits, abonnement figé, paiements | `Models/Plan.php`, `Models/Subscription.php`, `Models/Payment.php` | [Back-end](page:dev/backend) |
| Exercice fiscal | Verrouiller les écritures hors période ; création et clôture automatiques | `Http/Middleware/CheckFiscalYear.php` | [Exercice fiscal](page:rules/fiscal-year) |
| Numérotation des documents | Numéro sans trou ni doublon, par série | `Services/DocumentNumberingService.php` | [Numérotation](page:rules/numbering) |
| Montants et devise | Arrondi exact, devise de l'organisation | `Services/Money.php`, `Models/Currency.php` | [Devise et arrondis](page:rules/currency-rounding) |
| Langue des messages | Réponses en français ou en anglais | `Http/Middleware/SetLocale.php`, `backend/lang/` | [Back-end](page:dev/backend) |
| Format des réponses | Enveloppes de succès et d'erreur | `Http/Responses/ApiResponse.php`, `backend/bootstrap/app.php` | [Back-end](page:dev/backend) |

## À construire

Ces fonctionnalités sont conçues (voir `docs/context.md`) mais pas encore codées.

| Module | Fonctionnalités |
|---|---|
| Core (suite) | Contrôleurs d'organisation, d'entrepôts, d'utilisateurs, de rôles, d'exercices et de taxes ; envoi des logos ; réglage des modèles d'impression ; création d'une organisation complète ; attribution de forfait ; garde et connexion du SuperAdmin |
| Catalogue | Articles (produits et services), groupes d'articles, unités de mesure, stock par entrepôt |
| Tiers | Clients et fournisseurs |
| Ventes | Vente rapide avec remises par ligne et prix minimum, proformas et conversion, factures imprimables, bons de livraison |
| Achats | Bons de commande fournisseur |
| Stock | Entrées, sorties, transferts, réconciliation d'inventaire, alertes de stock bas |
| Analytics | Neuf rapports en lecture seule |
| ImportExport | Import et export CSV |
| Transverses | Journaux d'audit, limitation du débit, configuration CORS |

## Forfaits

Les limites d'un forfait (nombre d'utilisateurs, nombre d'entrepôts) et ses formats d'impression sont stockés dans la base mais **pas encore appliqués** : le blocage réel est prévu en version 2. Aujourd'hui, toutes les fonctionnalités sont disponibles quel que soit le forfait.
