# Handoff — mini-store-erp (Sessions 3 à 6)

> Fusion des handoffs des Sessions 3 à 5 + travail de la Session 6. Un seul fichier : remplace `docs/handoff.md`.
> Ne duplique pas `context.md`, `system-design.md` ni les ADR : ce fichier donne l'état exact, ce qui a changé et la suite. Le détail est dans les documents cités.

## 1. Contexte

Micro-ERP SaaS léger pour PME en Afrique de l'Ouest (Togo, UEMOA). Stack : Laravel 13 (backend) + Vue 3/Vite (frontend). Monorepo : `backend/` + `frontend/`. Nom du projet : **mini-store-erp** (confirmé, aucun renommage).

## 2. Statut

- Domaine clarifié et documenté. Conception faite : `system-design.md`, ADR-001 à 005, `PRODUCT.md`, `DESIGN.md`.
- **Module Core (backend) : socle codé ET testé** — multi-tenancy, auth Sanctum, permissions, taxes, plans/abonnements/paiements, seeders. **10 tests verts** (`AuthTest` ×6, `TenantIsolationTest` ×4). **Batch 6 terminé.**
- Reste à faire, dans l'ordre : dettes techniques (§7), controllers Core, module Plateforme (SuperAdmin), puis module Catalogue.
- Synchronisation repo : les changements de la Session 5 ont été commités par le propriétaire au début de la Session 6. Vérifier `git status` au besoin.

## 3. Documents de référence

| Fichier | Rôle |
|---|---|
| `docs/context.md` | **Source de vérité du domaine** : glossaire, règles métier, 49 permissions + matrice par défaut, vocabulaire français de l'interface, règles de gestion des utilisateurs et rôles, suppression/doublons, taxes, abonnements, impression. Seul le propriétaire le modifie : proposer, jamais en autonomie |
| `docs/system-design.md` | Schéma DB, carte des modules, flux critiques |
| `docs/adr/ADR-001…005` | Décisions techniques (multi-tenancy, auth, permissions, structure des modules, queue) |
| `docs/agent_instructions.md` | Méthodologie obligatoire (Règle d'Or, i18n, format d'API, etc.) |
| `PRODUCT.md`, `DESIGN.md`, `README.md` | Identité produit, design, présentation |

`context.md` et l'ADR-003 ont été vérifiés par script : mêmes 49 permissions, mêmes matrices. À refaire après toute modification de permission (seeders inclus).

## 4. Ce qui a changé depuis les Sessions 3 et 4

Le détail est dans `context.md` (sections indiquées).

- **Permissions** (« Permissions atomiques ») : 49, nommées `<ressource_pluriel>.<action>`. Défauts : Operator 11, Lead_Operator 21, Manager 45, Admin 49. Écarts avec la Session 3 : `stock.read` accordé à l'Operator (limité à son warehouse) ; `items.create/update`, `suppliers.create/update` accordés au Lead_Operator ; `customers.create` à l'Operator ; import et export réservés au Manager+ (une permission par entité : `items|customers|suppliers.import/export`, `sales.export`) ; `warehouses.create/update` Admin seul ; `taxes.manage` Manager+ ; `fiscal_years.manage` Admin.
- **Gestion des utilisateurs et des rôles** (« User & role management rules ») : le Manager reçoit `users.create/update/delete` et `roles.update` (rôles du dessous seulement). Règle 1 : périmètre = niveau hiérarchique strictement inférieur. Règle 2 : on ne voit et n'accorde que les permissions (par défaut) des rôles strictement inférieurs. Un seul Admin par organisation. Rôles personnalisables librement, stockés à plat (pas d'héritage runtime) ; un rôle bas peut avoir ce qu'un rôle haut n'a pas. Pas de création de rôle en v1.
- **SuperAdmin** : un seul compte développeur, sans permissions ; gère la plateforme (plans, attribution, organisations et leurs Admins), pas les utilisateurs du quotidien.
- **Abonnements** (« Plan », « Subscription », « Payment ») : catalogue `plans` global ; `subscriptions` = historique avec copie figée du plan, **un seul actif par organisation** ; `payments`. Mensuel ou annuel. Renouveler = un paiement + `expires_at` repoussé ; changer de plan ou de période = nouvel abonnement (ancien → `replaced`). v1 : le SuperAdmin attribue (paiement hors ligne), l'Admin consulte. Limites et formats d'impression par plan stockés, **blocage réel en v2**.
- **Ventes** : une seule `Sale`. Format d'impression choisi à l'impression par quiconque peut vendre (`thermal`, `standard`, `double`). Bon de livraison à la demande, un par vente, jamais pour un proforma. Plus de notion de « vente formelle ». Un proforma converti n'est plus supprimable.
- **Taxes** (« Tax calculation rules ») : `Tax`/`TaxType` dans Core ; taxe par défaut = vrai enregistrement (`organisations.default_tax_id`) ; taux et nom du type **figés sur les lignes** (`tax_rate`, `tax_type_name`) ; suppression seulement si jamais utilisée et non par défaut, sinon désactivation ; `taxes.manage` couvre types, taxes et import CSV.
- **Suppression, désactivation et doublons** (« Suppression, désactivation & doublons ») : jamais utilisé → suppression définitive ; utilisé → désactivation (`is_active`, ajouté à `customers` et `suppliers`). Suppression douce conservée seulement sur `organisations`, `warehouses`, `users`. Une seule règle de doublons (création, modification, import), appliquée par l'application, pas par `UNIQUE` (sauf code-barres).
- **Import** : 1000 lignes max par fichier (`IMPORT_MAX_ROWS`, `.env`), tout ou rien, rapport d'erreurs (100 premières à l'écran, CSV complet téléchargeable).
- **Réception de stock** : pas de fournisseur ni de bon de commande lié en v1 (origine dans `notes`).
- **i18n** : plus aucun libellé en base (la colonne `permissions.display_name` n'existe plus) ; libellés dans `lang/{fr,en}/permissions.php`. Vocabulaire français (« Vocabulaire de l'interface ») : Item → « article », Warehouse → « entrepôt », StockReconciliation → « réconciliation de stock ».
- **Rôles** : colonne `roles.is_active` présente mais **réservée à la v2**, sans effet en v1.

## 4 bis. Acquis des Sessions 3 et 4 (ne pas remettre en question)

Détail dans `context.md`. À garder en tête :

- **Vente** : une `Sale` validée est irréversible, `sales.delete` n'existe pas. Un proforma se supprime selon la hiérarchie (rôles inférieurs ou égaux ; le créateur peut toujours supprimer le sien) ; tout utilisateur ayant accès à l'entrepôt du proforma peut le convertir.
- **Entrepôts** : Operator et Lead_Operator sont limités à **un seul** entrepôt, affecté à la création du compte (leurs ventes, proformas et stock en dépendent). Manager et Admin voient tous les entrepôts.
- **Stock** : `MaterialReceipt` et `MaterialIssue` pour Lead_Operator et au-dessus ; `MaterialTransfer` et `StockReconciliation` pour Manager/Admin seulement. `StockReconciliation` : multi-lignes, limitée à un entrepôt, articles de type produit uniquement, validation irréversible avec `lockForUpdate()`, pas de brouillon pour le Lead_Operator. Retour client : un `MaterialReceipt` créé par Lead_Operator+, avec un motif libre obligatoire ; aucun remboursement tracé.
- **Bon de commande** : Manager/Admin ; champs `reference` (auto), `supplier_id` (requis), `date`, `notes` ; lignes `item_id`, `quantity`, `unit_price` (indicatif, facultatif), `tax_id` (facultatif). Aucun effet sur le stock.
- **Alertes de stock bas** : évaluées par entrepôt, `in_app` uniquement en v1.
- **Import/Export** : CSV uniquement. **Analytique** : 8 rapports définis dans `context.md`.
- **Interface 100 % pilotée par les permissions**, jamais écrite en dur par rôle.
- Un seul Admin par organisation ; pas de rôle Accountant ; le SuperAdmin est hors du système des organisations et invisible dans leur interface.

## 5. État du code — module Core

**Migrations** (`backend/database/migrations/`) : `…000009` plans, `…000010` organisations (porte `default_tax_id`), `…000011` subscriptions, `…000012` fiscal_years, `…000013` warehouses, `…000014` permissions, `…000015` roles, `…000016` super_admins, `…000017` users (+ password_reset_tokens, sessions), `…000018` role_permissions, `…000019` document_sequences, `…000020` tax_types, `…000021` taxes (ajoute `organisations.default_tax_id`), `…000022` payments. Plus cache, jobs et personal_access_tokens (Sanctum). Fichiers supprimés en Session 4 : `0001_01_01_000000_create_users_table.php` (remplacé par `…000017`) et `app/Models/User.php` (remplacé par `Core/Models/User.php`). `laravel/sanctum` est installé.

**`app/Modules/Core/`** :
- `Models/` : DocumentSequence, FiscalYear, Organisation, Payment, Permission, Plan, Role, Subscription, SuperAdmin, Tax, TaxType, User, Warehouse. **`HasFactory` + `newFactory()` explicite** sur Organisation, Role, Permission, User, Warehouse (les modèles vivent sous `App\Modules`, la détection auto de factory échoue).
- `Traits/BelongsToTenant.php`
- `Services/DocumentNumberingService.php`
- `Http/Middleware/` : SetTenantContext, CheckFiscalYear
- `Http/Controllers/AuthController.php`, `Http/Requests/LoginRequest.php`
- `Resources/UserResource.php`
- `routes.php` (stub vide) ; auth dans `routes/api.php` : `POST api/v1/auth/login`, `POST api/v1/auth/logout`, `GET api/v1/auth/me`
- `bootstrap/app.php` (alias middleware, route api, **`statefulApi()`**) ; `config/auth.php` (guard `super_admin`)

**Factories** (`database/factories/`) : `OrganisationFactory`, `RoleFactory`, `PermissionFactory`, `UserFactory` (réécrite en Session 6, rôle créé dans la même organisation), `WarehouseFactory`.

**Seeders** (`database/seeders/`) : `DatabaseSeeder` appelle `PermissionSeeder` (49 permissions, groupe = préfixe du nom), `PlanSeeder` (Starter, Pro, Enterprise — prix d'exemple), `OrganisationSeeder` (organisation « Boutique Test », abonnement Pro mensuel actif + un paiement, entrepôt « Dépôt Principal », exercice fiscal courant, taxes `TVA 18%` par défaut et `TVA 0% (exonéré)`, 4 rôles avec permissions, 4 utilisateurs).

**Langue** : `backend/lang/fr/permissions.php`, `backend/lang/en/permissions.php`. Langue par défaut de l'application : `en`.

**Tests** (`backend/tests/Feature/Modules/Core/`, miroir de `app/Modules/` — ADR-004) — **10 verts** :
- `AuthTest` : login valide (200, utilisateur + permissions, `tenant_id` en session) ; mauvais mot de passe → 422 ; utilisateur inactif → 422 ; logout (`assertGuest('web')`) ; `me` sans session → 401 ; `me` avec permissions de session.
- `TenantIsolationTest` : ressource d'un autre tenant → **404** ; témoin même tenant → 200 ; liste filtrée par tenant ; `organisation_id` auto-rempli à la création. Utilise deux **routes sondes** (`api/v1/_probe/warehouses`) enregistrées dans `setUp()` avec la pile `api` + `auth:sanctum` + `set.tenant`, car Core n'a pas encore d'endpoint scopé. **À remplacer par un vrai endpoint** quand `WarehouseController` existera.

**Bugs trouvés et corrigés en Session 6 (par les tests)** :
1. `bootstrap/app.php` n'appelait pas `$middleware->statefulApi()` → pas de session sur `api/*` → login en 500 (`Session store not set on request`).
2. `AuthController::logout()` appelait `Auth::logout()` : `auth:sanctum` rend la garde `sanctum` par défaut, qui n'a pas de `logout()` → 500. Corrigé : `Auth::guard('web')->logout()`.
3. `UserFactory` pointait vers `App\Models\User` (supprimé en Session 4).

## 6. Utilisateurs de test

| Email | Rôle | Warehouse |
|---|---|---|
| `operator@test.com` | Operator (niveau 1) | Dépôt Principal |
| `lead@test.com` | Lead_Operator (niveau 2) | Dépôt Principal |
| `manager@test.com` | Manager (niveau 3) | — |
| `admin@test.com` | Admin (niveau 4) | — |

Mot de passe de test : voir `OrganisationSeeder` (non recopié ici).

## 7. Dettes techniques (dans l'ordre)

> Batch 6 (tests Core : `AuthTest`, `TenantIsolationTest`) : **fait** en Session 6.

1. **Format de réponse API** : `{ success, data, meta }` partout (`AuthController` renvoie encore `{ user, permissions }`), y compris les réponses JSON des middleware et les erreurs de validation. Les assertions d'`AuthTest` devront suivre (`user.id` → `data.user.id`…).
2. **i18n** : messages écrits en dur dans `AuthController`, `SetTenantContext`, `CheckFiscalYear` et `LoginRequest` → `lang/fr/auth.php` et `lang/en/auth.php`. Touche les mêmes lignes que la dette 1 : à envisager dans le même batch.
3. **Limitation de débit** sur les routes d'authentification (login surtout).
4. **CORS et domaines Sanctum** (ADR-002) : `config/cors.php` absent du repo, `.env.example` sans `SANCTUM_STATEFUL_DOMAINS` ni `SESSION_DOMAIN`. Les tests passent grâce au défaut `localhost` de Sanctum. À configurer avant tout déploiement ; vérifier la doc officielle Laravel/Sanctum (versions actuelles) avant de coder.
5. **Couverture Core restante** : `SetTenantContext` (session absente → 401 `SESSION_EXPIRED`), `CheckFiscalYear` (aucun exercice ouvert → 422 `FISCAL_YEAR_CLOSED`), `DocumentNumberingService` (format, incrément, séquence par exercice, ligne de séquence créée à la première utilisation), `User::hasPermission/canManage/canDeleteOwnedBy`.
6. **SuperAdmin** : `SuperAdminSeeder` (identifiants depuis `.env`, jamais en dur), route `POST api/v1/super/auth/login`, middleware de liste blanche d'adresses IP (`.env`). Prévus par l'ADR-002, non codés.
7. **`CreateOrganisationAction`** (Core) : reprend ce que fait `OrganisationSeeder` (4 rôles et permissions, taxes par défaut et `default_tax_id`, exercice fiscal, abonnement) ; le seeder doit l'appeler.
8. **`AssignPlanAction`** : crée le nouvel abonnement, passe l'ancien à `replaced`, garantit un seul actif (transaction + verrou), avec test. Prévoir le passage automatique à `expired`.
9. **ADR-006 à écrire** (`/engineering:architecture`) : plans, abonnements, paiements (structure décidée en Session 5, aucun ADR ne la couvre).
10. **README** : racine → remplacer « inventaires » par « réconciliation de stock » ; `backend/README.md` → arborescence périmée (`app/Http/Controllers`, `app/Models`) au lieu de `app/Modules/`.
11. **Tables d'audit** (`activity_logs`, `sales_logs`, `permission_logs`, `access_logs`) : non créées. `AuthController` devra écrire `access_logs` (connexion, déconnexion, échec, session expirée).

## 8. Prochaine étape

1. Dettes 1 et 2 (format de réponse API + i18n des messages), de préférence avant d'écrire d'autres tests, pour qu'ils ciblent le format final. Puis dettes 3 à 5.
2. Controllers Core : `OrganisationController` (show, update), `WarehouseController` (CRUD), `UserController` (CRUD + activation), `RoleController` (index, show, update des permissions), `FiscalYearController` (CRUD + ouvrir/fermer), `TaxController` + `TaxTypeController`. Mettre à jour `Core/routes.php`, remplacer les routes sondes de `TenantIsolationTest`.
3. Module Plateforme (SuperAdmin) : plans, attribution, paiements, organisations et leurs Admins (dettes 6 à 9).
4. Module Catalogue : premier module métier, dépend d'un Core complet et testé.

## 9. Règles à respecter au codage

- **`UserController` et `RoleController`** : appliquer les règles 1 et 2 côté serveur ; un seul Admin ; invalider les sessions des utilisateurs d'un rôle modifié ; tracer dans le `Permission_Log` (qui, quoi, quand). À la création d'un Operator ou d'un Lead_Operator, l'affecter à un entrepôt choisi parmi ceux de l'organisation. **Tests d'élévation de privilèges obligatoires.**
- **Isolation tenant** : chaque test Feature crée deux organisations (ADR-001).
- **Portée entrepôt** : Operator et Lead_Operator ne voient que leur warehouse (ventes, proformas, stock, alertes, mouvements) — appliqué dans les requêtes, pas seulement dans l'interface.
- **Taxes** : taxe par défaut non supprimable ni désactivable ; suppression seulement si jamais utilisée ; `tax_rate` et `tax_type_name` figés sur `sale_lines` et `proforma_lines` (colonnes à créer avec le module Ventes).
- **Suppression et doublons** : une règle de validation partagée par les formulaires et l'import ; clés étrangères en `RESTRICT`.
- **Import** : `IMPORT_MAX_ROWS` ; import de `Tax` avec une colonne `tax_type` qui doit nommer un `TaxType` existant (jamais créé implicitement).
- **Bon de livraison** : `CreateDeliveryNoteAction` à la demande, un par vente.
- **Traçabilité** : `Activity_Log` pour les changements de prix et les suppressions de proforma ; `Permission_Log` pour les changements de rôle ou de permissions ; `Access_Log` pour les connexions.
- **i18n** : aucune chaîne visible en dur ; tout passe par `lang/fr` et `lang/en`.
- **Tests API stateful (acquis Session 6)** :
  - Envoyer l'en-tête `Referer: http://localhost` : Sanctum n'active la session que pour un domaine « stateful ».
  - Dans un test de logout, utiliser `assertGuest('web')` : la garde `sanctum` met l'utilisateur en cache pendant la requête.
  - Avec `actingAs()` + `withSession(['tenant_id' => …])`, créer les données du test **avant** la requête (le contexte tenant est lié par la requête).
  - Dans le contrôleur, ne jamais utiliser la garde par défaut pour des opérations de session : sous `auth:sanctum` elle vaut `sanctum`. Utiliser `Auth::guard('web')`.
  - Mots de passe : le cast `hashed` du modèle `User` hache la valeur passée à `create()` ; ne pas pré-hacher.

## 10. Points ouverts (non bloquants)

- Article désactivé avec du stock restant : autoriser sorties et réconciliation pour le vider (avis : oui) — à trancher au module Stock.
- Transfert entre warehouses touchant le warehouse d'un utilisateur limité : quelle visibilité ? — à trancher au module Stock.
- Quand la valeur par défaut de `roles.is_active` passera en v2, écrire les règles (pas de désactivation tant que des utilisateurs actifs ont le rôle ; jamais l'Admin).
- Module propriétaire des tables d'audit : `system-design.md` les range sous « Audit », mais l'ADR-004 n'a pas de module Audit (8 modules). Proposition : les placer dans Core, qui écrit déjà les connexions, rôles et utilisateurs — à trancher.

## 11. Prévu pour la v2

Changement de plan par l'Admin avec paiement en ligne ; Manager en lecture seule sur l'abonnement ; blocage réel par les limites et les formats d'impression du plan ; désactivation d'un rôle par défaut ; création de rôles personnalisés (`roles.create/delete` et règle de niveau hiérarchique) ; notifications email/SMS ; Redis comme driver de queue (ADR-005).

## 12. Décisions verrouillées

Détail dans `docs/adr/`. Multi-tenancy : base partagée + `BelongsToTenant`. Auth : Sanctum SPA (cookie httpOnly) + permissions en cache de session. Permissions : `role_permissions` à plat, sans héritage runtime. Modules : co-location `app/Modules/{Module}/` (`Http/Controllers`, `Http/Requests`, `Http/Middleware`, `Models`, `Resources`, `Services`, `Traits`). Queue : driver base de données en v1, prêt pour Redis. Rôles : Operator (1) → Lead_Operator (2) → Manager (3) → Admin (4), pas d'Accountant.

## 13. Skills suggérés

- `tdd` et `engineering:testing-strategy` — tests de chaque nouveau batch et tests d'élévation de privilèges.
- `engineering:code-review` — après chaque batch.
- `engineering:architecture` — ADR-006 (abonnements).
- `engineering:debug` — si des tests échouent.
- `frontend-design` et `impeccable` — quand le frontend démarre.

## 14. Instructions pour l'agent suivant

1. Lire `docs/context.md`, puis `docs/system-design.md`, `docs/adr/` et ce fichier. Vérifier `git status`.
2. Lire `docs/agent_instructions.md` : méthodologie stricte. La Règle d'Or (Quoi / Pourquoi / Avantages / Futur + validation explicite avant tout code) s'applique à chaque nouveau batch.
3. Ne jamais utiliser : `Article` (dans le code, l'API et les identifiants — l'interface française dit « article »), `StockAdjustment`, `Inventory`, `Client`, `Order`, `Product`.
4. Utiliser : `Item`, `StockReconciliation`, `StockEntry`, `Customer`, `Sale` / `Proforma`.
5. Ne jamais modifier `context.md` en autonomie : proposer un texte au propriétaire.
6. Méthode de collaboration validée : petits lots (le propriétaire est sur un plan gratuit), une décision à la fois, toujours donner le fichier, l'emplacement (ligne ou contenu) et le bloc exact à coller, et **redemander la version actuelle d'un fichier avant de le modifier** (sauf s'il a été collé dans la conversation en cours). Réponses brèves ; questions de clarification avant les réponses détaillées.
7. Méthode de test validée en Session 6 : une tranche verticale à la fois (RED → GREEN). Le propriétaire exécute `php artisan test --filter=…` et colle la sortie ; ne jamais affirmer qu'un test passe sans cette sortie.
8. Après toute modification de permissions, relancer la comparaison `context.md` / ADR-003 / seeders.
9. Piège connu : le formateur Markdown du propriétaire remplace parfois des `_` par des `*` dans les `.md` (ex. `Lead\*Operator`). Corrections cosmétiques laissées de côté volontairement ; ajouter `docs/` à `.prettierignore` les éviterait.
10. Déclencher `/handoff` en fin de session, fin de module, ou vers 75 % du contexte, sans attendre que le propriétaire le demande.
