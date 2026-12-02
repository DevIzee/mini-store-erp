# mini-store-erp

Micro-ERP SaaS léger pour les petites entreprises (boutiques, supérettes, grossistes) en Afrique de l'Ouest. Priorité à la simplicité d'usage sur l'exhaustivité fonctionnelle.

## Décisions architecturales

### Multi-tenancy

**Stratégie : Single database, `tenant_id` column filtering**

Every tenant-scoped model uses a `BelongsToTenant` trait that applies a Global Scope automatically. No raw `WHERE tenant_id =` in application code.

```php
class Sale extends Model {
    use BelongsToTenant; // Global scope injected automatically
}
```

- Single `php artisan migrate` updates all tenants instantly
- Single database backup
- Tenant isolation enforced at ORM level — not application logic

**Authentication flow:**

1. User submits email + password on `app.tonsaas.com`
2. Laravel verifies credentials → retrieves `tenant_id` linked to user
3. `tenant_id` stored in session
4. `BelongsToTenant` Global Scope reads session `tenant_id` on every query

**Tenant** = `Organisation` in domain language.

### Année Fiscale & Numérotation

**FiscalYear**:
Une période de comptabilité (en général une année) avec un `status` explicite. Elle sert de verrou dans le temps : aucun document financier (Sale, StockEntry, StockReconciliation, PurchaseOrder…) ne peut être créé, modifié ou supprimé dans un exercice `closed`. Contrôlé par un middleware avant chaque écriture financière, à la date du jour (fuseau de l'organisation). La suppression d'un proforma non converti est exemptée du verrou : il n'a aucun effet sur le stock ni sur les comptes.

Key fields: `organisation_id`, `name` (ex: `"Exercice 2025"`), `starts_at`, `ends_at`, `status` (`open` | `closed`).

Deux modes (`fiscal_year_mode`). Toutes les organisations sont en mode `simple` par défaut ; seul le SuperAdmin peut passer une organisation en `managed` :

- `simple` — tout est automatique. L'exercice est créé à la première écriture financière de la période (du dernier anniversaire de `fiscal_year_start` à la veille du suivant, nommé « Exercice AAAA »), et, dans la même transaction, les exercices précédents encore ouverts dont la date de fin est passée sont clos. Personne n'a rien à gérer.
- `managed` — l'Admin ouvre et clôt lui-même les exercices (`fiscal_years.manage`). Sans exercice ouvert qui couvre la date, aucune écriture financière n'est possible (`FISCAL_YEAR_CLOSED`). Pour les organisations suivies par un comptable.

**DocumentSequence**:
Compteur isolé qui produit les numéros de documents (voir ADR-006). Une **série** = (Organisation, type de document, portée, année civile). La portée est l'entrepôt pour la vente, le proforma et le bon de livraison, et l'organisation pour le bon de commande. Accès exclusif via `DocumentNumberingService` avec `lockForUpdate()` dans la transaction de création du document : le numéro est pris en dernière étape, donc aucun trou en cas d'échec.

Format stocké : `{PRÉFIXE}-{AA|AAAA}-{MM}-{COMPTEUR}` (ex. `M-26-11-000001`). Affiché sans tirets (`M2611000001`) par un helper unique.

- Préfixe : lettres A–Z, 1 à 10 caractères, par entrepôt (vente, proforma, bon de livraison) ou par organisation (bon de commande).
- Année : 2 ou 4 chiffres, au choix de l'organisation. Année civile, fuseau de l'organisation.
- Mois : mois de la date du jour.
- Compteur : 4 à 8 chiffres (6 par défaut), remis à 1 chaque année civile, jamais chaque mois. Pas d'incrémentation fixé à 1.

Deux stratégies existent dans le schéma (`numbering_strategy`) : `yearly_reset` (remise à zéro annuelle, recommandée, compatible SYSCOHADA) et `continuous` (jamais remis à zéro). **En v1, seule `yearly_reset` est codée.**

Règles :

- Le format (préfixe, année, largeur) est copié dans la série à sa création : un changement de réglage ne vaut que pour les séries pas encore créées (nouvelle année, ou tant qu'aucun document n'existe dans la série de l'année).
- Un préfixe est refusé s'il est déjà utilisé, pour le même type de document, par une autre portée de la même organisation.
- La date d'un document est toujours celle du jour, non modifiable (pas d'antidatage). Une vente n'est jamais supprimable ; un proforma supprimé laisse un trou dans la série `PRO` (attendu).

Principe de conception : `fiscal_year_mode` et `numbering_strategy` sont des réglages de l'organisation. Passer de `simple` à `managed` (SuperAdmin) ou changer la stratégie de numérotation ne demande aucun changement de code, seulement un changement de réglage.

**BarcodeScanner** (composant UI réutilisable):
A reusable UI component that identifies an Item by its `barcode` field. Available in the following contexts:

- `Sale` (quick sale, Invoice, Proforma) → adds Item to cart with quantity 1, adjustable
- `StockEntry — MaterialReceipt` → identifies incoming Item
- `StockEntry — MaterialIssue` → identifies Item being removed
- `StockEntry — MaterialTransfer` → identifies Item being moved
- `StockReconciliation` → identifies Item being counted

Rules:

- Manual input is **always available** regardless of scanner state — scan is an enhancement, never a requirement
- Activated/deactivated globally in `Organisation` settings (`barcode_scanner_enabled: boolean`)
- When deactivated: component is hidden everywhere, manual input handles all flows
- An Item without a barcode is simply unreachable by scan — no error, no blocking

- Devise : **XOF (franc CFA), zone UEMOA**, sans décimale à l'affichage. Une seule devise par organisation : jamais de devises mélangées dans une même organisation.
- Les devises sont dans la table `currencies` (code, nom, symbole, nombre de décimales, actif). XOF seul en v1. Ajouter une devise pour toute une organisation = une ligne dans `currencies` et son activation par le SuperAdmin. La devise d'une organisation n'est plus modifiable dès qu'un document existe.
- Tous les montants sont stockés en `DECIMAL(15, 4)`.
- `currency_code` (`VARCHAR(3)`) est stocké sur `Organisation` (clé étrangère vers `currencies`), `Sale` et `Proforma`, pour l'exactitude historique.
- Tout arrondi et tout formatage passent par le service `Money` (décimales lues dans `currencies`) : jamais de « 0 décimale » écrit en dur ailleurs.
- Les taux de change et les devises mélangées sont hors périmètre (chantier lourd : marge, valeur du stock, rapports).

1. Cashier signals the return to hierarchy (comment or alert — no system action on stock)
2. `Lead_Operator` or above manually creates a `StockEntry — MaterialReceipt` to reintroduce goods, with a mandatory free-text note explaining the reason
3. Any financial settlement (refund, credit) is handled outside the system
   No `CreditNote` is generated. The two acts (stock and financial) are intentionally decoupled.

### Vente & Facturation

**Sale**:
A confirmed, immediate counter transaction between a cashier and a customer. Irreversible once validated. Triggers stock decrement.
_Avoid_: Order, Transaction, Operation

**Proforma**:
A draft sale sent to a customer for approval before commitment. Does not affect stock. Converted into a Sale upon customer confirmation.

Deletion rules (hierarchical): a user can delete any Proforma created by a user with a lower or equal role. The creator can always delete their own. Deletion upward (a lower role deleting a higher role's Proforma) is forbidden.

Conversion to Sale: any user with access to the Proforma's Warehouse can convert it — no role restriction beyond Warehouse scope. Conversion is not limited to the creator.

A Proforma converted into a Sale can no longer be deleted or converted again. An unconverted Proforma is deleted permanently, traced in the `Activity_Log`.

À la conversion, la vente reçoit un numéro de la série de vente de l'entrepôt du proforma et la date du jour, et le proforma est lié à la vente (`converted_sale_id`). Un proforma est une entité distincte de la vente (tables séparées) : il n'a aucun effet sur le stock, il peut être supprimé tant qu'il n'est pas converti, et il a sa propre série de numéros (`PRO`). La facture et le proforma partagent le même modèle d'impression, avec des éléments affichés ou masqués selon le document ; le proforma s'imprime en A4 uniquement. La suppression d'un proforma non converti n'est pas bloquée par la clôture de l'exercice (aucun effet sur le stock ni sur les comptes) ; sa création passe en revanche par le contrôle de l'exercice, comme tout document.

_Avoid_: Quote, Estimate, Order

**Invoice**:
Le document imprimé d'une `Sale` validée. Il n'a pas de table propre : le numéro de facture est le numéro de la vente (`sales.reference`). Tout utilisateur pouvant créer une vente choisit le format à l'impression (voir « Documents imprimables ») : ticket thermique 80 mm, impression standard (A4, A5… réglée dans la boîte d'impression du navigateur) ou facture double (feuille paysage portant deux factures portrait identiques, à découper après impression). Les formats disponibles vont dépendre du forfait de l'organisation. Les modèles d'impression sont du code front, choisis par l'organisation.
_Avoid_: Bill, Receipt, Facture

**SaleLine**:
→ Voir la définition sous « Entrepôts & Affectation ». Chaque ligne porte `warehouse_id`, `item_id`, `item_name` (désignation figée), `quantity`, `unit_price` (HT), `discount_amount`, `net_amount` (HT arrondi de la ligne), `tax_rate` et `tax_type_name` (figés).
_Avoid_: Item, OrderLine, Product line

**DeliveryNote**:
A printable document generated on demand from a validated Sale, with a button next to the Sale, by any user who can create a Sale. Accompanies physical goods delivered to a Customer and is signed by the Customer upon receipt. One per Sale, created on first request. Not available for Proformas.
_Avoid_: BonDeLivraison, ShippingNote, Packing slip

**PurchaseOrder**:
A digital document sent to a Supplier to request goods or services. Created for traceability and to avoid manual paper forms. Has no effect on stock, no workflow, no status. Can be printed and sent manually. Can be deleted.

Fields: `reference` (auto-generated), `supplier_id` (required), `date`, `notes` (free text).
Lines: `item_id`, `quantity`, `unit_price` (indicative, optional), `tax_id` (optional per line).

Access: `Manager` and `Admin` only — Lead_Operator cannot create or delete PurchaseOrders.

_Avoid_: Order, SupplierOrder, CommandeFournisseur

### Stock

**StockEntry**:
A recorded stock movement entered manually by an authorised user. Always references a Warehouse and an Item. Three subtypes exist. The sole source of truth for daily stock changes alongside Sale-triggered outbound movements.
_Avoid_: StockMovement, StockOperation, Mouvement

**StockEntry — MaterialReceipt**:
Inbound movement: adds stock quantity (relative). Used for initial stock loading, received goods outside a standard purchase flow, or surplus found during a count.
Example: "Add 10 units of rice to Warehouse A."
Not linked to a Supplier or a PurchaseOrder, by design (v1): the origin of the goods (supplier, customer return…) is recorded in the free-text `notes`.

**StockEntry — MaterialIssue**:
Outbound movement: removes stock quantity (relative) without generating a Sale. The removed value is posted as a loss. Used for breakage, expired goods, theft, or internal consumption.
Example: "Remove 2 bottles (breakage) from Warehouse B."

**StockEntry — MaterialTransfer**:
Lateral movement between two Warehouses. Total stock quantity unchanged across the organisation. Restricted to `Manager` and `Admin` — Lead_Operator cannot initiate transfers.
Example: "Move 5 cartons from Warehouse 1 to Warehouse 2."

**StockReconciliation**:
A multi-line absolute stock correction document, scoped to exactly one Warehouse. Only `product`-type Items can be added to a line (services have no stock). Has a mandatory `description` (ex: "Réconciliation après inventaire du 30 Mai 2026") and a `status` (`draft` | `validated`).

- **Draft**: the user enters the physically counted quantity per line. The system shows a _provisional_ delta for review, but nothing is posted to stock yet.
- **Validated**: irreversible. At the exact moment of validation, the system re-fetches the live system stock for each line (not the value shown when the draft was opened), computes the final delta, and posts the adjustment. Each validated line stores: system stock before, applied delta (+/-), new real stock after.
- **Concurrency safety**: validation acquires a row-level DB lock (`lockForUpdate`) on the concerned Item_Stock rows for the duration of the calculation + update, preventing concurrent Sales or StockEntry from racing with the reconciliation.

Requires `Manager` or `Admin` role — Lead\*Operator has no access to this feature.
_Avoid_: StockAdjustment, Correction, Inventory adjustment, Inventory

**Extraction list** (fonctionnalité, pas une entité du domaine):
An exportable/printable report listing Items with their current stock, filterable by Warehouse or Item\*Group before generation. Used to support the physical counting process on paper — not a persisted document, no system state. The physical count it supports is then entered into a StockReconciliation.
_Avoid_: Inventory, Stock count document

### Alertes de stock bas

Configurable per Organisation via `low_stock_threshold_mode` (`global` | `per_item`):

- `global` — a single `low_stock_threshold` value on `Organisation` applies to every Item. The field is hidden from the Item form.
- `per_item` — `low_stock_threshold` becomes a required field on the Item form, set individually per Item.

Evaluated **per Warehouse**, not aggregated across the Organisation — consistent with `Item_Stock (item_id, warehouse_id, quantity)`. An Item can be "low" in Warehouse A while fine in Warehouse B.

Notification channel: schema provisioned (`notification_channels` — extensible list, e.g. `in_app`, `email`, `sms`) but **only `in_app` is implemented in v1**. Visible to `Lead_Operator` and above, scoped to their accessible Warehouse(s).

### Tiers

**Customer**:
A person or organisation that buys from the business. All sales are immediate cash transactions — no credit accounts.

Fields: `name` (required), `phone`, `email`, `address`, `tax_id` (NIF/IFU).
_Avoid_: Client, Buyer, Account

**Supplier**:
A person or organisation that sells goods or services to the business.

Fields: `name` (required), `phone`, `email`, `address`, `tax_id` (NIF/IFU), `contact_name` (nom du représentant), `contact_phone`.
_Avoid_: Vendor, Provider, Fournisseur

### Catalogue

**Item**:
Une entité vendable, physique (`product`) ou immatérielle (`service`). Même formulaire pour les deux types. Elle a un nom, un code-barres facultatif, un prix de vente et un prix de vente minimum facultatif (`min_selling_price`, inférieur ou égal au prix de vente, valable pour les deux types : vendre en dessous exige la permission `sales.override_price_limits`). Un `product` exige en plus un prix d'achat, une `reference` (saisie à la main, unique dans l'organisation) et un groupe d'articles ; un `service` n'exige ni référence ni groupe (`item_group_id` facultatif). Le type est **immuable** après la création.

- `product`: subject to stock control. `purchase_price` required (enables gross margin calculation). Cannot be sold if available stock < requested quantity (blocking, not a warning). Generates StockEntry on validated Sale.
- `service`: no stock tracking, no StockEntry generated. Only `selling_price` required. `purchase_price` is nullable.
  _Avoid_: Article (in code, API and identifiers — the French UI label for `Item` is « article », defined in `lang/fr`), Product, SKU, Goods

**Item_Group**:
Une catégorie qui regroupe les articles pour les rapports et la navigation. Un groupe par défaut `Uncategorised` existe toujours et ne peut pas être supprimé : c'est le groupe de repli des produits, caché de la liste du formulaire de création mais accepté par le serveur. Les services n'ont pas de groupe, et les rapports par groupe les ignorent.
_Avoid_: ArticleGroup, Category, Family, Department

**UnitOfMeasure**:
The unit in which an Item is counted or sold (piece, kg, litre, carton…).
_Avoid_: Unit, Measure

**Item_Stock**:
A pivot record linking an Item to a Warehouse with its current available quantity. Stock quantity never lives on the Item itself. One Item can exist across multiple Warehouses without duplicating its master record.
Schema: `(item_id, warehouse_id, quantity)`
_Avoid_: StockLevel, ItemWarehouse

### Entrepôts & Affectation

**Warehouse**:
A physical or logical stock location. `Operator` and `Lead_Operator` are assigned to exactly **one** Warehouse at account creation — they can only see and act on data (sales, proformas, stock) from their assigned Warehouse. `Manager` and `Admin` have full visibility across all Warehouses and can mix items from different Warehouses in a single Sale.
_Avoid_: Depot, Store, Location

**SaleLine**:
Une ligne d'article d'une Sale. Elle porte toujours son propre `warehouse_id` (entrepôt source du décrément de stock), `item_id`, `item_name` (désignation figée à l'émission), `quantity`, `unit_price` (HT), `discount_amount` (remise de la ligne, en montant), `net_amount` (HT de la ligne, arrondi) et la taxe figée (`tax_rate`, `tax_type_name`). Il n'y a pas de montant de TVA par ligne : voir « Tax calculation rules ». Pour `Operator`/`Lead_Operator`, le `warehouse_id` est rempli automatiquement avec l'entrepôt affecté à l'utilisateur ; pour les rôles supérieurs, il est sélectionnable par ligne.
_Avoid_: OrderLine, CartItem

### Utilisateurs & Accès

**Permission**:
An atomic, system-wide, hardcoded action a user can perform. Named `<resource_plural>.<action>` in snake\*case (e.g. `sales.create`, `items.update`, `stock.material_receipt`). Standard verbs: `read`, `create`, `update`, `delete`, plus specific actions (`import`, `export`, `convert`, `dismiss`). Never modified per tenant.
_Avoid_: Right, Access, Privilege

**Permission_Group**:
A named collection of related Permissions to simplify role configuration in the admin UI. Example: `Manage_Stock` bundles create, read, update, import, export on stock movements.
_Avoid_: PermissionSet, AccessGroup

**Role**:
A named set of Permissions specific to one Tenant. Four default roles exist (Operator, Lead_Operator, Manager, Admin). Their default permissions are cumulative (each default role starts with the permissions of the roles below it, plus more), but each Tenant can then customise every role independently (add or remove permissions per role): a lower role may hold a permission that a higher role does not. Creating new roles is not available in v1. Default roles cannot be deleted. The `roles.is_active` column exists but is reserved for v2 (deactivating a default role) and has no effect in v1. Permissions are stored flat per role in `role_permissions`: there is no runtime inheritance, so customising one role never changes another.

Default role hierarchy (ascending, cumulative defaults):

```
Operator → Lead_Operator → Manager → Admin
```

| Role            | Primary responsibility                                                                                                  |
| --------------- | ----------------------------------------------------------------------------------------------------------------------- |
| `Operator`      | Counter sales, invoices (any print format), barcode scan, proformas                                                     |
| `Lead_Operator` | Daily operations: stock receipts and issues, catalogue, customers and suppliers upkeep                                  |
| `Manager`       | Purchase orders, stock transfers, reconciliation, analytics, import/export; manages Operator and Lead_Operator accounts |
| `Admin`         | Everything + organisation settings, configurations; views the Organisation's subscription (read-only in v1)             |

**Permission customisation rules:**

- Every role's permissions are customisable per Organisation (add/remove) — except Admin's locked core
- There is **exactly one Admin per Organisation** (= the client/tenant owner in business language)
- `Admin` has a **locked permission set** (cannot be removed by anyone, including SuperAdmin): organisation settings, user/role management. The Admin can **view** the Organisation's subscription (plan, expiry, limits) but cannot change it in v1: the SuperAdmin creates the plans and assigns them to Organisations.
- `Admin` can modify permissions of all roles below them, but **cannot modify their own permissions** and cannot see or interact with SuperAdmin.
- `SuperAdmin` (developer-only): exists outside the tenant system, never visible in the UI. Can modify Admin permissions if needed. SuperAdmin actions are never logged or visible to any tenant user. Not a Role — a separate auth layer.

**User & role management rules (Manager and Admin):**

- Scope (rule 1): a user can only see and manage users and roles of a **strictly lower** hierarchy level than their own. A Manager manages `Operator` and `Lead_Operator`; the Admin also manages `Manager`. Nobody sees or modifies a user or role of their own level or above.
- Permissions (rule 2): a user can only see and grant the permissions linked to roles of a **strictly lower** hierarchy level than their own (the default permissions of those roles, from the default matrix). A Manager only sees and grants those of `Operator` and `Lead_Operator`; the Admin those of `Operator`, `Lead_Operator` and `Manager`. Permissions specific to one's own role (e.g. `users.*` and `roles.update` for the Manager, `organisation.settings` for the Admin) are never passed down.
- The `Admin` role can never be assigned to another user (one Admin per Organisation). A user created by a Manager or Admin is assigned to one Warehouse (`Operator` / `Lead_Operator`), chosen among the Organisation's Warehouses.
- Roles are shared by the whole Organisation: changing a role's permissions applies to every user holding it and invalidates their active sessions. Every change is recorded in the `Permission_Log` (who, what changed, when).
- `SuperAdmin` scope (v1: a single developer account): creates subscription plans, assigns them, manages Organisations (including switching their fiscal year mode to `managed`) and their Admin (role and permissions included). It does not manage day-to-day users: that is done by the Admin and Managers of each Organisation.

**User Profile** (accessible to every user regardless of role, no permission required):

- Language preference
- Password change
- Email / phone update
- Account recovery settings
- UI preferences (theme colours, display density, etc.)

_Avoid_: Profile, Group, Level, UserType

**User**:
A person with access to the system, identified by phone or email. Has a language, timezone, currency preference, and belongs to one Role per Tenant.
_Avoid_: Account, Member, Agent

### Suppression, désactivation & doublons

**Suppression et désactivation.** Un enregistrement jamais utilisé se supprime pour de bon. Un enregistrement utilisé (référencé par un autre) ne se supprime jamais : on le désactive (`is_active`), ce qui le masque des listes de choix tout en conservant l'historique. Les clés étrangères en `RESTRICT` l'imposent aussi côté base.

| Entité                              | Règle                                                                                                                                                                                            |
| ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `Item`                              | supprimable si jamais utilisé ; sinon désactivé. Un article désactivé n'est plus proposé dans les nouvelles ventes, proformas, bons de commande et entrées de stock ; il reste dans l'historique |
| `Customer`, `Supplier`              | supprimable si jamais utilisé ; sinon désactivé (même principe)                                                                                                                                  |
| `Item_Group`, `UnitOfMeasure`       | supprimable si jamais utilisé ; sinon conservé. Le groupe `Uncategorised` n'est jamais supprimable                                                                                               |
| `Tax`                               | supprimable si jamais utilisée et si ce n'est pas la taxe par défaut ; sinon désactivée                                                                                                          |
| `Proforma`, `PurchaseOrder`         | suppression définitive, tracée dans l'`Activity_Log` (hiérarchique pour `Proforma`) ; un `Proforma` converti en `Sale` n'est plus supprimable                                                    |
| `Sale`                              | jamais supprimée                                                                                                                                                                                 |
| `Organisation`, `Warehouse`, `User` | suppression douce (`deleted_at`) ; un `Warehouse` et un `User` se désactivent aussi (`is_active`)                                                                                                |

**Doublons.** Une seule règle, appliquée à la création manuelle, à la modification et à l'import. Champs comparés, par Organisation :

| Entity          | Fields compared                                            |
| --------------- | ---------------------------------------------------------- |
| `Item`          | `name`, `barcode` (if provided), `reference` (if provided) |
| `Item_Group`    | `name`                                                     |
| `UnitOfMeasure` | `name`                                                     |
| `Customer`      | `name`, `email`, `phone`, `tax_id`                         |
| `Supplier`      | `name`, `email`, `phone`, `tax_id`                         |
| `Tax`           | `name`                                                     |

Comparison is case-insensitive, accent-insensitive and ignores leading, trailing and double spaces (`"Kofi  MENSAH"` = `"kofi mensah"`). `phone` is compared on digits only (spaces, `+` and dashes ignored). Homonyms are not allowed: a matching name alone rejects the record. A record is never compared to itself on update. Deactivated records still count (the error message suggests reactivating instead of recreating). The check is done by the application through one shared rule, not by `UNIQUE` constraints (except the barcode and the item reference, which also keep a `UNIQUE` index): the database collation must not be relied upon for case and accent handling.

### Audit & Traçabilité

**Activity_Log**:
Records every CRUD action on sensitive data (price changes, stock edits, proforma deletions). Stores before/after values as JSON. Linked to User, Tenant, IP address.

**Sales_Log**:
Records every validated Sale: user ID, sale ID, amount, timestamp, terminal. Immutable.

**Permission_Log**:
Records every change to a User's role or permissions: who changed it, what changed, when.

**Access_Log**:
Records all logins, logouts, IP addresses, terminals, and expired sessions.

### Analytics & Reporting

Rapports v1 (liste volontairement restreinte — stats avancées repoussées aux versions suivantes) :

1. Ventes par période (jour/semaine/mois) — montant total, nombre de transactions
2. Nombre de ventes (une vente = une facture) sur une période
3. Ventes par Item — quantités vendues, chiffre d'affaires généré
4. Produits les plus vendus (classement par quantité ou CA)
5. Marge brute (`selling_price` − `purchase_price`) par Item et globale
6. Valeur du stock actuel (quantité × `purchase_price`) par Warehouse
7. Ventes par caissier (Operator)
8. Meilleurs clients (Customer) — classement par CA ou nombre d'achats
9. Ventes par service — quantités vendues et chiffre d'affaires par service

Les rapports par article et par groupe (3, 4) ne comptent que les produits dans les groupes ; la marge brute (5) et la valeur du stock (6) ne concernent que les produits. Les services ont leur propre rapport (9).

### Import / Export

Unified module — user selects the entity to import or export (Item, Customer, Supplier, Item_Group, UnitOfMeasure, etc.). Format: **CSV uniquement en v1**.

**Activation toggle:** `import_export_enabled: boolean` on Organisation settings (Admin). If disabled, the entire module is hidden from all users. SuperAdmin can also force-disable it platform-wide.

**Import order** (dependency chain — must be respected) :
`UnitOfMeasure` → `Item_Group` → `Tax` → `Item` → `Customer` / `Supplier`

`Item_Stock` import: **SuperAdmin / developer only** — not exposed in the tenant UI in v1.

**Access by role (defaults, customisable per Organisation):**

| Action                                                                                                         | Rôle minimum par défaut |
| -------------------------------------------------------------------------------------------------------------- | ----------------------- |
| Export (`items.export`, `customers.export`, `suppliers.export`, `sales.export`)                                | `Manager`               |
| Import `Item`, `Item_Group`, `UnitOfMeasure` (`items.import`)                                                  | `Manager`               |
| Import `Customer`, `Supplier` (`customers.import`, `suppliers.import`)                                         | `Manager`               |
| Import `Tax` (`taxes.manage`; the `tax_type` column must name an existing TaxType, none is created implicitly) | `Manager`               |

**Import rules (strict) :**

- Missing parent reference → line rejected with explicit error. No silent creation.
- `Item` : la colonne `reference` est requise pour un produit (unique dans l'organisation), avec un groupe d'articles existant (y compris `Uncategorised`). Un service n'a ni référence ni groupe.
- Pre-import validation report before any write: all errors listed by row/column, nothing committed until file is clean.
- Case-insensitive matching for reference lookups (Item_Group name, UnitOfMeasure name…)
- Duplicate detection: a row whose compared fields (see table below) match an existing record, or another row of the same file, is rejected with an "already exists" error (no silent overwrite)
- Rejection report: for each rejected row — row number, column, value and reason (e.g. `Row 12, column email: "a@b.com" already exists (Customer "Kofi Mensah")`). The screen shows the first 100 errors; the full report is downloadable as CSV
- Encoding: UTF-8 enforced, BOM stripped if present
- Empty/malformed rows: skipped with warning
- All-or-nothing per import session: if any row fails validation, entire import is blocked until fixed
- Maximum file size: **1000 data rows per import** (configurable via `IMPORT_MAX_ROWS`, same for all roles). A larger file is rejected at upload with an explicit error, before queuing. Split it into several files respecting the import order.

- Duplicate detection: the general duplicate rule applies (see « Suppression, désactivation & doublons »): a row matching an existing record, or another row of the same file, is rejected with an "already exists" error (no silent overwrite)

**Export:** same entity selector. Exports current data as CSV. Relationships exported as human-readable labels (not raw IDs) for readability and re-importability.

### Paramètres & Configuration

Two strictly separated levels — no overlap, no delegation.

**Organisation settings** (Admin only):
Identité de l'entreprise (nom, forme juridique, IFU, RCCM, adresse, téléphone, email), deux logos (en-tête, pied de page ; envoi de fichier uniquement), devise (XOF, non modifiable dès qu'un document existe), fuseau horaire, langue par défaut, `numbering_strategy` (en v1, seule la remise à zéro annuelle est codée), format de numérotation (année sur 2 ou 4 chiffres, largeur du compteur de 4 à 8, préfixe du bon de commande), taxe par défaut, `low_stock_threshold_mode`, `barcode_scanner_enabled`, `thermal_print_logo`, en-tête et pied de page (textes), choix des modèles d'impression par emplacement et des éléments affichés (en-tête, pied de page), plafond de remise par ligne (`max_line_discount_percent`, 0 par défaut), abonnement (consultation seule).

Les préfixes de numérotation de la vente, du proforma et du bon de livraison ne sont **pas** des paramètres de l'organisation : ils se règlent **par entrepôt** (obligatoires à la création de l'entrepôt, lettres A–Z, 1 à 10 caractères).

Le mode d'exercice fiscal (`fiscal_year_mode`) n'est pas un réglage de l'Admin : `simple` par défaut, seul le SuperAdmin peut passer l'organisation en `managed`.

**User Profile** (every user, always accessible regardless of role, no permission required):
Language, password, email/phone, account recovery settings, UI preferences (theme colours, display density, etc.).

### Documents imprimables

Documents concernés : la facture (`Invoice`, impression d'une `Sale` : ticket thermique 80 mm, standard, double), le proforma (A4), le bon de livraison (A4) et le bon de commande (A4). Toutes les impressions se font par le navigateur : les pages sont dessinées en code et imprimées avec l'outil d'impression du navigateur.

**v1 — modèles, en-tête et pied de page :**

- La mise en page est du code front. Il existe **cinq emplacements** de modèles : facture/proforma A4 (même modèle, avec des éléments affichés ou masqués selon le document), facture double, ticket thermique 80 mm, bon de livraison, bon de commande. Plusieurs modèles peuvent exister par emplacement.
- La base ne stocke que des **clés de modèles**. Le registre (`document_templates`) est géré par le SuperAdmin, qui peut ajouter ou retirer des modèles ; les modèles par défaut ne peuvent pas être retirés. Chaque organisation choisit son modèle par emplacement (`document_layouts`). Si le modèle choisi a été retiré ou n'existe plus dans le code, le modèle par défaut de l'emplacement s'applique.
- Chaque organisation configure :
  - **En-tête** : un logo (envoi de fichier uniquement, PNG/JPEG/WebP, pas de SVG), nom de l'entreprise, forme juridique, adresse, téléphone, email, IFU, RCCM
  - **Pied de page** : un logo (envoi de fichier uniquement), mentions légales, slogan, coordonnées bancaires, texte libre
- L'Admin choisit, pour chaque emplacement, d'afficher l'en-tête, le pied de page ou les deux.

**Print formats per document:**

- `Invoice` → format chosen at printing time by any user who can create a Sale (no extra permission, no role restriction):
  - `thermal` — 80mm thermal ticket. Logo is optional: `thermal_print_logo: boolean` on Organisation settings — graceful degradation to text-only if disabled.
  - `standard` — a single invoice; paper size (A4, A5…) is set in the browser print dialog.
  - `double` — landscape sheet holding two identical portrait invoices side by side, to be cut after printing (e.g. customer copy and shop copy).
- The print formats available to an Organisation are a feature of its subscription plan. Structure exists in v1; enforcement comes in v2, like the other plan limits.
- `Proforma` → A4, même modèle que la facture standard
- `DeliveryNote` → A4
- `PurchaseOrder` → A4

_(Reste à définir : Point 8 — Paramètres & Configuration utilisateur vs Organisation)_

**Organisation**:
The business entity (Tenant) using the SaaS. Has full fiscal identity and branding settings.

Key fields: `name`, `legal_status` (SARL, SUARL, SA, Établissement…), `ifu` (Identifiant Fiscal Unique), `rccm` (Registre du Commerce et du Crédit Mobilier), `address`, `po_box`, `phone`, `email`, `logo_header` et `logo_footer` (deux logos : en-tête et pied de page), `currency`, `timezone`, `language`, `fiscal_year_start`.

`legal_status` appears next to the organisation name on all printed documents (invoices, tickets, proformas).
`ifu` and `rccm` appear on all Invoices and DeliveryNotes.

**Plan**:
A subscription offer of the platform catalogue, created and maintained by the SuperAdmin (not per Organisation). Has a monthly and/or yearly price (`price_monthly`, `price_yearly`; empty = not offered for that period), `limits` (JSON — max users, max warehouses; absent = unlimited) and `features` (JSON — e.g. available print formats). A Plan that was ever assigned cannot be deleted, only deactivated (`is_active`).
Key fields: `name`, `price_monthly`, `price_yearly`, `currency_code`, `limits`, `features`, `is_active`, `sort_order`.
_Avoid_: Package, Tier, Forfait

**Subscription**:
The SaaS subscription of one Organisation to one Plan. An Organisation has **at most one active Subscription at a time**: switching Plan (upgrade or downgrade) or billing period creates a new Subscription and marks the previous one `replaced`. Holds a **frozen copy** of the Plan at assignment time (`plan_name`, `price`, `limits`, `features`): editing a Plan never changes existing Subscriptions. The billing period is `monthly` or `yearly`; renewing records a Payment and extends `expires_at` (+1 month / +1 year). In v1 the SuperAdmin assigns and renews (payment collected offline) and the Admin can only view it; in v2 the Admin will be able to change plan and pay online. Structure exists in v1 but feature-gating is not enforced until v2.
Key fields: `plan_id`, `plan_name`, `billing_period`, `price`, `limits`, `features`, `status` (`active`, `expired`, `suspended`, `replaced`), `starts_at`, `expires_at`.
_Avoid_: License, Forfait

**Payment**:
A payment recorded against a Subscription (one per paid period). In v1 it is recorded manually by the SuperAdmin (`provider` = `manual`); online providers come in v2.
Key fields: `subscription_id`, `amount`, `method` (`cash`, `mobile_money`, `bank_transfer`, `other`), `reference`, `status` (`pending`, `paid`, `failed`, `refunded`), `provider`, `provider_reference`, `paid_at`.
_Avoid_: Transaction (an Invoice is a sales document, not a payment)

**Tax**:
A named fiscal charge applied to a SaleLine or ProformaLine. Has a `rate` (percentage) and belongs to a `TaxType`. Fully configurable per Organisation by any user holding `taxes.manage` (create, edit, deactivate, delete, CSV import). Multiple taxes can coexist on the same Invoice.
Example: `TVA 18%`, `TVA 0% (exonéré)`.
_Avoid_: VAT, Rate, Taxe

**TaxType**:
A category of tax that groups related Tax rates, per Organisation. Designed for extensibility — new tax types (TTS, withholding tax…) can be created by users holding `taxes.manage`, without code changes.
Example: `TVA`, `TTS`.
_Avoid_: TaxCategory, FiscalType

**Tax calculation rules:**

- Every Organisation is created with the `TaxType` `TVA` and two taxes: `TVA 18%` (the default tax) and `TVA 0% (exonéré)`
- Les montants sont calculés par le service `Money` (`brick/math`, arrondi au plus proche avec 0,5 vers le haut, aux décimales de la devise). Ligne : `net = arrondi(prix HT × quantité − remise de ligne)`. TVA : calculée **une seule fois par taux**, sur la somme des bases nettes de ce taux, puis arrondie. HT total = somme des lignes arrondies ; TTC = HT + TVA totale. Tout ce qui est affiché s'additionne exactement.
- Chaque ligne (`SaleLine`, `ProformaLine`) fige **une copie du taux appliqué (`tax_rate`), du nom du type de taxe (`tax_type_name`) et de la désignation de l'article**. Il n'y a ni montant de TVA ni TTC par ligne : les montants de TVA sont stockés par taux dans `sale_tax_totals` / `proforma_tax_totals`.
- Changing a Tax's rate (or renaming a Tax or TaxType) only affects future documents: past Sales and Proformas never change
- Multiple rates can appear on the same document (e.g. 18% on line 1, 0% on line 2)
- Le pied de la facture ou du ticket affiche les totaux par type de taxe et par taux, lus dans `sale_tax_totals` / `proforma_tax_totals` (jamais depuis la `Tax` courante).
- Il n'y a **pas de remise globale** : seule la remise de ligne existe, en montant, calculée et affichée par ligne. Elle est plafonnée par `max_line_discount_percent` de l'organisation (0 par défaut) ; une remise ou un prix qui franchit ce plafond ou le prix de vente minimum de l'article est refusé, sauf avec la permission `sales.override_price_limits`.
- Each Organisation has a **default tax** (`default_tax_id`, a real `Tax`): an Item with no tax of its own (`tax_id`) uses it
- A Tax can be deactivated (hidden from selection lists, kept for history). It can be deleted only if it is never used (no Item, no document line) and is not the default tax. The default tax can be neither deleted nor deactivated until another default is chosen

### Vocabulaire de l'interface (français)

Le code, l'API et les identifiants utilisent les termes du glossaire (`Item`, `Warehouse`, `StockReconciliation`…). L'interface en français les affiche via `lang/fr`, avec ces libellés :

| Terme du domaine                                                        | Libellé français                                       |
| ----------------------------------------------------------------------- | ------------------------------------------------------ |
| `Item` / `Item_Group`                                                   | article / groupe d'articles                            |
| `Warehouse`                                                             | entrepôt                                               |
| `StockReconciliation`                                                   | réconciliation de stock                                |
| `StockEntry` — `MaterialReceipt` / `MaterialIssue` / `MaterialTransfer` | entrée de stock / sortie de stock / transfert de stock |
| `Customer` / `Supplier`                                                 | client / fournisseur                                   |
| `Sale` / `Proforma` / `PurchaseOrder`                                   | vente / proforma / bon de commande                     |

### Permissions atomiques

Permissions are system-wide, hardcoded, and role-independent. Roles are pre-configured bundles of permissions, customisable per Organisation.
Permission labels are **not stored in the database**: they live in `lang/fr/permissions.php` and `lang/en/permissions.php`, keyed by permission name (e.g. `__('permissions.items.read')`).

**Ventes**

| Permission                    | Description                                                                                                                                 |
| ----------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| `sales.create`                | Créer une vente (Sale)                                                                                                                      |
| `sales.read`                  | Voir les ventes (scoped warehouse pour Operator/Lead_Operator)                                                                              |
| `proformas.create`            | Créer un Proforma                                                                                                                           |
| `proformas.read`              | Voir les Proformas (scoped warehouse)                                                                                                       |
| `proformas.delete`            | Supprimer un Proforma (hierarchical — cf. règle Proforma)                                                                                   |
| `proformas.convert`           | Convertir un Proforma en Sale                                                                                                               |
| `sales.override_price_limits` | Vendre sous le prix minimum d'un article ou au-delà de la remise maximale (Manager et Admin ; avec confirmation, tracé dans l'Activity_Log) |

Note: `sales.delete` n'existe pas — une Sale validée est permanente et irréversible.

**Stock**

| Permission                | Description                                                         |
| ------------------------- | ------------------------------------------------------------------- |
| `stock.read`              | Voir les niveaux et mouvements de stock (scoped warehouse)          |
| `stock.material_receipt`  | Créer un MaterialReceipt (Lead_Operator+)                           |
| `stock.material_issue`    | Créer un MaterialIssue (Lead_Operator+)                             |
| `stock.material_transfer` | Créer un MaterialTransfer (Manager/Admin uniquement)                |
| `stock.reconciliation`    | Créer et valider une StockReconciliation (Manager/Admin uniquement) |

**Catalogue**

| Permission     | Description       |
| -------------- | ----------------- |
| `items.read`   | Voir les Items    |
| `items.create` | Créer un Item     |
| `items.update` | Modifier un Item  |
| `items.delete` | Supprimer un Item |

**Tiers**

| Permission               | Description                                |
| ------------------------ | ------------------------------------------ |
| `customers.read`         | Voir les Customers                         |
| `customers.create`       | Créer un Customer                          |
| `customers.update`       | Modifier un Customer                       |
| `customers.delete`       | Supprimer un Customer                      |
| `suppliers.read`         | Voir les Suppliers                         |
| `suppliers.create`       | Créer un Supplier                          |
| `suppliers.update`       | Modifier un Supplier                       |
| `suppliers.delete`       | Supprimer un Supplier                      |
| `purchase_orders.read`   | Voir les PurchaseOrders (Manager/Admin)    |
| `purchase_orders.create` | Créer un PurchaseOrder (Manager/Admin)     |
| `purchase_orders.update` | Modifier un PurchaseOrder (Manager/Admin)  |
| `purchase_orders.delete` | Supprimer un PurchaseOrder (Manager/Admin) |

**Utilisateurs & Rôles**

| Permission     | Description                                                   |
| -------------- | ------------------------------------------------------------- |
| `users.read`   | Voir les utilisateurs de rang inférieur au sien               |
| `users.create` | Créer un utilisateur de rang inférieur au sien                |
| `users.update` | Modifier un utilisateur de rang inférieur au sien             |
| `users.delete` | Désactiver un utilisateur de rang inférieur au sien           |
| `roles.read`   | Voir les rôles de rang inférieur au sien et leurs permissions |
| `roles.update` | Modifier les permissions des rôles de rang inférieur au sien  |

**Rapports**

| Permission       | Description                      |
| ---------------- | -------------------------------- |
| `analytics.read` | Accéder aux rapports analytiques |

**Import / Export**

| Permission         | Description                              |
| ------------------ | ---------------------------------------- |
| `items.import`     | Importer Item, Item_Group, UnitOfMeasure |
| `items.export`     | Exporter Item, Item_Group, UnitOfMeasure |
| `customers.import` | Importer Customer                        |
| `customers.export` | Exporter Customer                        |
| `suppliers.import` | Importer Supplier                        |
| `suppliers.export` | Exporter Supplier                        |
| `sales.export`     | Exporter les ventes (Sale)               |

**Configuration**

| Permission              | Description                                                                                                                               |
| ----------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| `organisation.settings` | Modifier les paramètres de l'Organisation (Admin uniquement, verrouillé)                                                                  |
| `warehouses.read`       | Voir les Warehouses (scoped warehouse pour Operator/Lead_Operator)                                                                        |
| `warehouses.create`     | Créer un Warehouse (Admin uniquement)                                                                                                     |
| `warehouses.update`     | Modifier un Warehouse (Admin uniquement)                                                                                                  |
| `fiscal_years.manage`   | Ouvrir et fermer un exercice fiscal (Admin uniquement ; utile seulement en mode `managed`, l'exercice étant automatique en mode `simple`) |
| `taxes.manage`          | Gérer les taxes et types de taxe : créer, modifier, désactiver, supprimer, importer (Manager et Admin)                                    |
| `alerts.read`           | Voir les alertes de stock bas (scoped warehouse)                                                                                          |
| `alerts.dismiss`        | Marquer une alerte de stock bas comme lue (scoped warehouse)                                                                              |

**Permissions par rôle par défaut :**

| Permission                    | Operator |    Lead_Operator    |    Manager     |    Admin    |
| ----------------------------- | :------: | :-----------------: | :------------: | :---------: |
| `sales.create`                |    ✅    |         ✅          |       ✅       |     ✅      |
| `sales.read`                  |    ✅    |         ✅          |       ✅       |     ✅      |
| `proformas.create`            |    ✅    |         ✅          |       ✅       |     ✅      |
| `proformas.read`              |    ✅    |         ✅          |       ✅       |     ✅      |
| `proformas.delete`            | ✅ (own) | ✅ (own + Operator) | ✅ (all below) |  ✅ (all)   |
| `proformas.convert`           |    ✅    |         ✅          |       ✅       |     ✅      |
| `sales.override_price_limits` |    ❌    |         ❌          |       ✅       |     ✅      |
| `stock.read`                  |    ✅    |         ✅          |       ✅       |     ✅      |
| `stock.material_receipt`      |    ❌    |         ✅          |       ✅       |     ✅      |
| `stock.material_issue`        |    ❌    |         ✅          |       ✅       |     ✅      |
| `stock.material_transfer`     |    ❌    |         ❌          |       ✅       |     ✅      |
| `stock.reconciliation`        |    ❌    |         ❌          |       ✅       |     ✅      |
| `items.read`                  |    ✅    |         ✅          |       ✅       |     ✅      |
| `items.create`                |    ❌    |         ✅          |       ✅       |     ✅      |
| `items.update`                |    ❌    |         ✅          |       ✅       |     ✅      |
| `items.delete`                |    ❌    |         ❌          |       ✅       |     ✅      |
| `customers.read`              |    ✅    |         ✅          |       ✅       |     ✅      |
| `customers.create`            |    ✅    |         ✅          |       ✅       |     ✅      |
| `customers.update`            |    ❌    |         ✅          |       ✅       |     ✅      |
| `customers.delete`            |    ❌    |         ❌          |       ✅       |     ✅      |
| `suppliers.read`              |    ❌    |         ✅          |       ✅       |     ✅      |
| `suppliers.create`            |    ❌    |         ✅          |       ✅       |     ✅      |
| `suppliers.update`            |    ❌    |         ✅          |       ✅       |     ✅      |
| `suppliers.delete`            |    ❌    |         ❌          |       ✅       |     ✅      |
| `purchase_orders.read`        |    ❌    |         ❌          |       ✅       |     ✅      |
| `purchase_orders.create`      |    ❌    |         ❌          |       ✅       |     ✅      |
| `purchase_orders.update`      |    ❌    |         ❌          |       ✅       |     ✅      |
| `purchase_orders.delete`      |    ❌    |         ❌          |       ✅       |     ✅      |
| `users.read`                  |    ❌    |         ❌          |   ✅ (below)   | ✅ (below)  |
| `users.create`                |    ❌    |         ❌          |   ✅ (below)   | ✅ (below)  |
| `users.update`                |    ❌    |         ❌          |   ✅ (below)   | ✅ (below)  |
| `users.delete`                |    ❌    |         ❌          |   ✅ (below)   | ✅ (below)  |
| `roles.read`                  |    ❌    |         ❌          |   ✅ (below)   | ✅ (below)  |
| `roles.update`                |    ❌    |         ❌          |   ✅ (below)   | ✅ (below)  |
| `analytics.read`              |    ❌    |         ❌          |       ✅       |     ✅      |
| `items.import`                |    ❌    |         ❌          |       ✅       |     ✅      |
| `items.export`                |    ❌    |         ❌          |       ✅       |     ✅      |
| `customers.import`            |    ❌    |         ❌          |       ✅       |     ✅      |
| `customers.export`            |    ❌    |         ❌          |       ✅       |     ✅      |
| `suppliers.import`            |    ❌    |         ❌          |       ✅       |     ✅      |
| `suppliers.export`            |    ❌    |         ❌          |       ✅       |     ✅      |
| `sales.export`                |    ❌    |         ❌          |       ✅       |     ✅      |
| `organisation.settings`       |    ❌    |         ❌          |       ❌       | ✅ (locked) |
| `warehouses.read`             |    ✅    |         ✅          |       ✅       |     ✅      |
| `warehouses.create`           |    ❌    |         ❌          |       ❌       |     ✅      |
| `warehouses.update`           |    ❌    |         ❌          |       ❌       |     ✅      |
| `fiscal_years.manage`         |    ❌    |         ❌          |       ❌       |     ✅      |
| `taxes.manage`                |    ❌    |         ❌          |       ✅       |     ✅      |
| `alerts.read`                 |    ❌    |         ✅          |       ✅       |     ✅      |
| `alerts.dismiss`              |    ❌    |         ✅          |       ✅       |     ✅      |
