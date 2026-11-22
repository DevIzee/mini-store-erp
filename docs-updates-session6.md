# Mises à jour de documents — Session 6 (ADR-006)

> Source de vérité des décisions : `docs/adr/ADR-006-numerotation-devise-modeles-logos.md`.
> Ce fichier liste, document par document, ce qui change. Il est jetable : à supprimer une fois les modifications appliquées.
> **Partie A = `docs/context.md` : seul le propriétaire le modifie.** Les parties B à E (`system-design.md`, `PRODUCT.md`, README, ADR-001) sont des blocs prêts à coller.

---

## A. `docs/context.md` — propositions (propriétaire uniquement)

**A1. Section « Année Fiscale & Numérotation » → remplacer le paragraphe `DocumentSequence`** (de « **DocumentSequence**: » jusqu'à « …requires no code change — only a config update. ») par :

```
**DocumentSequence**:
Compteur isolé qui produit les numéros de documents (voir ADR-006). Une **série** = (Organisation, type de document, portée, année civile) ; la portée est l'entrepôt (vente, proforma, bon de livraison) ou l'organisation (bon de commande). Accès exclusif via `DocumentNumberingService` avec `lockForUpdate()` dans la transaction de création du document (prise du numéro en dernière étape : aucun trou en cas d'échec).

Format stocké : `{PRÉFIXE}-{AA|AAAA}-{MM}-{COMPTEUR}` (ex. `M-26-11-000001`) ; affiché sans tirets (`M2611000001`) par un helper unique. Préfixe : lettres A–Z, 1 à 10 caractères, par entrepôt (vente, proforma, bon de livraison) ou par organisation (bon de commande). Année : 2 ou 4 chiffres. Compteur : 4 à 8 chiffres (6 par défaut), remis à 1 chaque année civile, jamais chaque mois. Pas d'incrémentation fixé à 1. Année et mois : date du jour, fuseau de l'organisation.

Le format (préfixe, année, largeur) est copié dans la série à sa création : un changement de réglage ne vaut que pour les séries pas encore créées (nouvelle année, ou tant qu'aucun document n'existe dans la série de l'année). Un préfixe est refusé s'il est déjà utilisé, pour le même type de document, par une autre portée de l'organisation.

La date d'un document est toujours celle du jour, non modifiable (pas d'antidatage). Une vente n'est jamais supprimable ; un proforma supprimé laisse un trou dans la série `PRO` (attendu).
```

**A2. Même section → remplacer le paragraphe commençant par « Two numbering strategies »** : conserver la définition de `yearly_reset` et `continuous`, ajouter la phrase : « En v1, seule `yearly_reset` est codée ; `continuous` reste documenté. » Supprimer les puces « `document_prefix` » et « `sequence_padding` », remplacées par le paragraphe A1.

**A3. Section « Vente & Facturation » → `Invoice`** remplacer par :

```
**Invoice**:
Le document imprimé d'une `Sale` validée (pas de table propre : le numéro de facture est `sales.reference`). Tout utilisateur pouvant créer une vente choisit le format à l'impression : ticket thermique 80 mm, impression standard (A4, A5… réglée dans la boîte d'impression du navigateur) ou facture double. Les modèles d'impression sont du code front, choisis par l'organisation (voir « Documents imprimables »).
```

**A4. `Proforma`** ajouter après « Conversion to Sale… » :

```
À la conversion, la vente reçoit un numéro de la série de vente de l'entrepôt du proforma et la date du jour ; le proforma est lié à la vente (`converted_sale_id`). Un proforma est une entité distincte de la vente (tables séparées) : aucun effet sur le stock, suppression possible tant qu'il n'est pas converti, série `PRO` propre. Facture et proforma partagent le même modèle d'impression (éléments affichés ou masqués selon le document) ; le proforma s'imprime en A4 uniquement.
```

**A5. `Item`** remplacer la liste par :

```
- Même formulaire pour `product` et `service`. `reference` (saisie à la main, unique dans l'organisation) et le groupe sont **obligatoires pour un produit**, non requis pour un service (`item_group_id` facultatif). Le type est **immuable** après création.
- `min_selling_price` facultatif (produit et service), inférieur ou égal à `selling_price`.
- `product`: subject to stock control. `purchase_price` required … (inchangé)
- `service`: no stock tracking … (inchangé)
```

**A6. `Item_Group`** remplacer par : « Une catégorie… Un groupe par défaut `Uncategorised` existe toujours et ne peut pas être supprimé : groupe de repli pour les produits, caché de la liste du formulaire de création mais accepté par le serveur. Les services n'ont pas de groupe. »

**A7. Section « Tax calculation rules »** remplacer les puces « Tax is calculated at the line level… » et « Invoice/ticket footer… » par :

```
- Montants calculés par le service `Money` (`brick/math`, arrondi HALF_UP aux décimales de la devise) : ligne = `round(prix HT × quantité − remise de ligne)` ; TVA calculée une seule fois par taux sur la somme des bases nettes de ce taux, puis arrondie ; HT total = somme des lignes arrondies ; TTC = HT + TVA totale.
- Chaque ligne fige `tax_rate`, `tax_type_name` et la désignation de l'article ; les totaux de TVA par (type, taux) sont stockés dans `sale_tax_totals` / `proforma_tax_totals`, source unique du pied de facture. Il n'y a pas de `tax_amount` par ligne ni de TTC par ligne.
- Pas de remise globale : seule la remise de ligne (en montant) existe.
```

**A8. Section « Devise »** (les puces « Current target currency… » et « Multi-currency is not implemented ») : remplacer par « Devise : XOF, zone UEMOA. Une seule devise par organisation (jamais de mélange), choisie dans la table `currencies` ; XOF seul en v1. Provision en base (table `currencies`, service `Money`) pour ajouter une devise sans modifier le code des ventes. »

**A9. « Documents imprimables »** remplacer « v1 — Header/Footer configurable… » et « Template extensibility » par : cinq emplacements de modèles (facture/proforma A4, facture double, ticket 80 mm, bon de livraison, bon de commande) ; la base stocke des clés de modèles (registre géré par le SuperAdmin, modèles par défaut non retirables, repli sur le modèle par défaut) ; deux logos par organisation (en-tête, pied de page), envoi de fichier uniquement ; l'Admin choisit par emplacement l'en-tête, le pied ou les deux. Remplacer « Proforma → A4 PDF only » et « DeliveryNote → A4 PDF only » par « A4, impression par le navigateur ».

**A10. « Paramètres & Configuration » (Organisation settings)** ajouter : `max_line_discount_percent` (plafond de remise par ligne, 0 par défaut), format de numérotation (année 2/4 chiffres, largeur du compteur, préfixe du bon de commande), logos, choix des modèles. Préfixes de vente, proforma et bon de livraison : par entrepôt (obligatoires à la création de l'entrepôt).

**A11. Permissions** : 50 au total. Ajouter à la section « Ventes » : `sales.override_price_limits` — « Vendre sous le prix minimum ou au-delà de la remise maximale (Manager et Admin par défaut, avec confirmation, tracé dans l'Activity_Log) ». Matrice par défaut : ✅ Manager, ✅ Admin. À reporter dans l'ADR-003, `PermissionSeeder`, `OrganisationSeeder` et `lang/{fr,en}/permissions.php` **au moment du module Ventes**, puis relancer la comparaison `context.md` / ADR-003 / seeders.

**A12. « Doublons »** : ajouter `reference` à la ligne `Item` (« `name`, `barcode` (if provided), `reference` (if provided) »).

**A13. « Analytics & Reporting »** : remplacer « 2. Nombre de factures (Invoice) » par « Nombre de ventes (une vente = une facture) ». Ajouter : les rapports 3 à 6 (par article, produits les plus vendus, marge brute, valeur du stock) distinguent produits et services (marge brute et valeur du stock : produits uniquement) ; un rapport dédié aux services s'ajoute.

**A14. « Import / Export »** : `Item` : colonne `reference` ; pour un produit, un groupe existant (y compris `Uncategorised`) est requis.

---

## B. `docs/system-design.md`

- **§1 Module Map** : dans Ventes, retirer `Invoice`.
- **§2** : ajouter aux tables scopées `sale_tax_totals`, `proforma_tax_totals`, `document_layouts` ; aux tables **sans** `BelongsToTenant` : `currencies`, `document_templates` (catalogues globaux gérés par le SuperAdmin).
- **§3.1 `organisations`** : retirer `logo`, `doc_prefix_sale`, `doc_prefix_proforma`, `doc_prefix_delivery`, `sequence_padding`, `template_name` ; ajouter `doc_year_format TINYINT NOT NULL DEFAULT 4` (2 | 4), `doc_counter_width TINYINT NOT NULL DEFAULT 6` (4 à 8), `max_line_discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0`, `logo_header_path VARCHAR(500) NULLABLE`, `logo_footer_path VARCHAR(500) NULLABLE` ; `currency_code` devient FK → `currencies`.
- **§3.1 `warehouses`** : ajouter `prefix_sale`, `prefix_proforma`, `prefix_delivery` (`VARCHAR(10) NOT NULL`, lettres A–Z).
- **§3.1 `document_sequences`** : remplacer par la structure de l'ADR-006 §1.
- **§3.1 nouvelles tables** : `currencies`, `document_templates`, `document_layouts` (structures dans l'ADR-006 §5 et §6).
- **§3.2 `items`** : ajouter `reference VARCHAR(100) NULLABLE` (`UNIQUE (organisation_id, reference)`), `min_selling_price DECIMAL(15,4) NULLABLE` ; `item_group_id` devient `NULLABLE` ; ajouter la note « type immuable ».
- **§3.5 `proformas` et `sales`** : supprimer `converted_to_sale_id` de `proformas` et le remplacer par `converted_sale_id BIGINT NULLABLE UNIQUE FK → sales` ; supprimer `sales.proforma_id` ; ajouter `seller_snapshot JSON NOT NULL`, `customer_snapshot JSON NULLABLE`, `reference_search` (voir ADR-006 §1) ; `total_ht`, `total_tax`, `total_ttc` calculés comme dans l'ADR-006 §3.
- **§3.5 `*_lines`** : supprimer `tax_amount` ; ajouter `item_name VARCHAR(255) NOT NULL`, `discount_amount DECIMAL(15,4) NOT NULL DEFAULT 0`, `net_amount DECIMAL(15,4) NOT NULL`.
- **§3.5 nouvelles tables** : `sale_tax_totals` et `proforma_tax_totals` (`sale_id` / `proforma_id`, `tax_type_name`, `tax_rate`, `base_amount`, `tax_amount`).
- **§3.5 `invoices`** : **supprimer la table** et sa description ; ajouter la note « Le document facture est l'impression de `sales` ; son numéro est `sales.reference` ».
- **§4 Architecture** : Ventes sans `Invoice.php` ni `InvoiceController.php` ; Core : ajouter `Services/Money.php`, `Models/Currency.php`, `DocumentTemplate.php`, `DocumentLayout.php`.
- **§5.3** : remplacer par la génération décrite dans l'ADR-006 §1 (insertOrIgnore, verrou, format figé).
- **§5.4** : remplacer « Créer Invoice (auto) » et « GenerateDocumentNumberAction × 1 » par : calcul via `Money` (lignes, TVA par taux, totaux) ; contrôle du prix minimum et de la remise maximale ; prise du numéro **en dernière étape** ; création des `sale_tax_totals`.
- **§6 Décisions** : ajouter des lignes « `invoices` supprimée », « TVA par taux, `*_tax_totals` », « Série par entrepôt », « `Money` unique pour les arrondis ».

## C. `PRODUCT.md`

- Section « Contraintes terrain » : « Impression A4 : la facture SYSCOHADA doit s'imprimer proprement… » → ajouter « (impression par le navigateur, pages dessinées en code) ».
- Section « Ce que le produit ne fait pas (v1) » : remplacer « ❌ Multi-devises actives (XOF uniquement en v1) » par « ❌ Plusieurs devises dans une même organisation, taux de change (la devise est prévue par organisation, XOF seul en v1) ».
- Section « Périmètre v1 » : « ✓ Factures A4 PDF (SYSCOHADA-compatible) » → « ✓ Factures A4 (impression navigateur, SYSCOHADA-compatible) » ; ajouter « ✓ Remises par ligne et prix minimum contrôlé » et « ✓ Modèles d'impression et logos par organisation ».
- Section « Utilisateurs types » : ajouter à l'Operator « Ne peut pas vendre sous le prix minimum ni au-delà de la remise maximale (alerte visible) » et au Manager « Peut vendre sous le prix minimum, avec confirmation ».

## D. `README.md` (racine) et `backend/README.md`

- Tableau « Stack technique » (racine) : « SQLite (dev) / MySQL ou PostgreSQL (prod) » → « MySQL 8+ (dev et prod) ».
- `backend/README.md` : « SQLite (dev) — MySQL / PostgreSQL (prod) » → « MySQL 8+ (dev et prod) » ; section « Installation » : ajouter la création de la base MySQL locale et de la base de test (voir Batch 8a).
- (Déjà en dette) racine : « inventaires » → « réconciliation de stock » ; `backend/README.md` : arborescence `app/Modules/`.

## E. `docs/adr/ADR-001-multi-tenancy.md`

Ligne « Schema-per-tenant… Le projet supporte MySQL et PostgreSQL » → « Le projet cible MySQL 8+ (production et développement) ; ce pattern, propre à PostgreSQL, créerait une dépendance inutile ». **À appliquer si vous confirmez que PostgreSQL n'est plus visé** (vous avez dit que la cible de production est MySQL).
