# ADR-006 — Numérotation, montants, devise, modèles de documents, logos et article

**Status :** Accepted (3 points restent à valider par un comptable — voir « Points ouverts »)
**Date :** Session 6
**Décideurs :** Propriétaire du projet

---

## Contexte

Avant de coder les modules Catalogue et Ventes, la Session 6 a revu les choix qui seraient coûteux à changer une fois des factures émises : format du numéro de document, calcul des montants et de la TVA, devise, modèles d'impression, logos, et règles propres aux articles (produit / service). Le projet est en développement, rien n'est déployé : les migrations existantes sont modifiées en place puis `migrate:fresh` (exception assumée à la règle « migrations additives » de `agent_instructions.md`, valable tant que rien n'est déployé).

## Décision

### 1. Numéro de document

**Format stocké** : `{PRÉFIXE}-{AA|AAAA}-{MM}-{COMPTEUR}`, par exemple `M-26-11-000001`.
**Format affiché** : le même sans tirets (`M2611000001`), produit par **un seul helper** (jamais de `str_replace` dispersé).

| Partie   | Règle                                                                                                                                                                                                                                                                                                                  |
| -------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Préfixe  | Lettres A–Z majuscules, 1 à 10 caractères. Par **entrepôt** pour la vente, le proforma et le bon de livraison (colonnes `warehouses.prefix_sale`, `prefix_proforma`, `prefix_delivery`, obligatoires à la création de l'entrepôt). Par **organisation** pour le bon de commande (`organisations.doc_prefix_purchase`). |
| Année    | 2 ou 4 chiffres, au choix de l'organisation (`organisations.doc_year_format` : `2` ou `4`). Année **civile**.                                                                                                                                                                                                          |
| Mois     | Mois de la date du jour.                                                                                                                                                                                                                                                                                               |
| Compteur | Largeur 4 à 8, 6 par défaut (`organisations.doc_counter_width`). Repart à 1 chaque **année civile**, jamais chaque mois. Pas d'incrémentation fixé à 1 partout (non exposé).                                                                                                                                           |

Année et mois sont calculés dans le **fuseau de l'organisation**. La date d'un document est toujours celle du jour (fuseau de l'organisation), non modifiable : pas d'antidatage. Une vente n'est jamais supprimable. Les proformas supprimés laissent des trous dans la série `PRO` : attendu, seule la série des ventes doit rester continue.

**Série** = (organisation, type de document, portée, année civile). Portée = l'entrepôt pour vente / proforma / bon de livraison (le bon de livraison suit l'entrepôt de sa vente), l'organisation pour le bon de commande.

**Table `document_sequences`** (remplace la version précédente à clé primaire composite) :

```
id                  BIGINT PK
organisation_id     BIGINT   NOT NULL   FK → organisations
document_type       VARCHAR(50) NOT NULL  -- 'sale' | 'proforma' | 'delivery_note' | 'purchase_order'
scope_id            BIGINT   NOT NULL DEFAULT 0  -- id de l'entrepôt ; 0 = niveau organisation
year                SMALLINT NOT NULL            -- année civile
prefix              VARCHAR(10) NOT NULL         -- copie figée à la création de la série
year_format         TINYINT  NOT NULL            -- 2 | 4, copie figée
counter_width       TINYINT  NOT NULL            -- 4 à 8, copie figée
last_value          BIGINT   NOT NULL DEFAULT 0
created_at          TIMESTAMP

UNIQUE (organisation_id, document_type, scope_id, year)
```

`scope_id` n'est pas une clé étrangère (une colonne `warehouse_id` nullable casserait l'unicité : MySQL accepte plusieurs NULL). Les entrepôts ne sont jamais supprimés définitivement (suppression douce), donc l'intégrité tient.

**Règle de changement de format** : le préfixe, le format d'année et la largeur sont copiés dans la série à sa création, au premier document de l'année. Changer un réglage ne touche donc que les séries pas encore créées : une nouvelle année, ou l'année en cours tant qu'aucun document n'existe dans la série. Un changement en milieu d'année est impossible par construction. L'interface affiche « effectif à partir de… ».

**Réservation du préfixe** : un préfixe est refusé s'il est déjà utilisé, pour le même type de document, par une **autre** portée de la même organisation (contrôle sur `document_sequences`). La même portée peut le reprendre. Deux organisations peuvent partager un préfixe.

**Génération** : dans la transaction de création du document, **en dernière étape** (après le stock, pour raccourcir le verrou) :

1. insérer la série si elle n'existe pas (`insertOrIgnore`, protégé par l'index unique : pas de course à la première vente de l'année) ;
2. `SELECT … FOR UPDATE` sur la ligne ;
3. incrémenter et formater avec les valeurs **figées de la série**.

Un échec annule la transaction : aucun trou. Unicité du document : `UNIQUE (organisation_id, reference)` sur chaque table de document.

**Recherche** : l'utilisateur tape le numéro tel qu'affiché (sans tirets). Une colonne dérivée et indexée (`reference_search`, sans tirets) sert à la recherche ; sa création via le générateur de migrations de Laravel est à vérifier dans `vendor/` avant de coder. Sinon : retrait des tirets à la requête.

**`numbering_strategy`** : seule la remise à zéro annuelle (`yearly_reset`) est codée en v1. Le mode `continuous` reste documenté dans le schéma, non codé.

### 2. Proforma, vente, facture

- Tables **séparées** : `proformas` / `proforma_lines` d'un côté, `sales` / `sale_lines` de l'autre. Le proforma n'a aucun effet sur le stock et se supprime (suppression définitive, tracée) tant qu'il n'est pas converti ; la vente est irréversible. Les fusionner en une table à statut obligerait à protéger chaque règle (suppression, stock, séquence) par une condition sur le statut.
- La table **`invoices` est supprimée** : elle n'aurait plus aucune donnée propre. « Facture » est le document imprimé d'une vente ; le numéro de facture est `sales.reference`. `InvoiceController` disparaît ; le rapport « nombre de factures » devient le nombre de ventes. `delivery_notes` reste (elle a `signed_at` et se crée à la demande).
- **Conversion proforma → vente** : la vente reçoit un numéro de la série `sale` de l'entrepôt du proforma, la date du jour. Le lien est `proformas.converted_sale_id` (nullable, unique). **`sales.proforma_id` est supprimé** : une seule source de vérité. Un proforma converti n'est ni reconvertible ni supprimable.
- **Impression** : un seul modèle de page pour la facture et le proforma (éléments affichés ou masqués selon le document). Le proforma s'imprime en A4 uniquement.

### 3. Montants, remises, TVA

Prix saisis **HT** (par le personnel ; le client voit l'écran HT / TVA / TTC). Tous les calculs passent par un service **`Money`** basé sur `brick/math` (déclaré dans `composer.json`, contrainte `^0.14` imposée par `ramsey/uuid`), arrondi `HALF_UP` au nombre de décimales de la devise. Aucune décimale n'est écrite en dur ailleurs.

1. **Ligne** : `net = round(prix × quantité − remise de ligne)`.
2. **TVA** : par taux, calculée **une seule fois** sur la somme des bases nettes de ce taux, puis arrondie.
3. **Totaux** : `total_ht` = somme des lignes arrondies ; `total_tax` = somme des TVA par taux ; `total_ttc = total_ht + total_tax`. Tout ce qui est affiché s'additionne exactement.

Conséquences sur le schéma (ventes **et** proformas) :

- `sale_lines` / `proforma_lines` : **`tax_amount` supprimé** ; ajout de `item_name` (désignation figée), `discount_amount`, `net_amount` (HT arrondi de la ligne). `tax_id`, `tax_rate`, `tax_type_name` restent (figés).
- Nouvelles tables **`sale_tax_totals`** et **`proforma_tax_totals`** : une ligne par couple (nom du type de taxe, taux) avec `base_amount`, `tax_amount` (arrondi) ; source unique du pied de facture. Pas de colonne JSON (mal interrogeable).
- Pas de TTC par ligne sur les documents : il ne s'additionnerait pas exactement.
- **Pas de remise globale.** Remise **par ligne**, en montant, calculée et affichée par ligne.

### 4. Prix minimum et remise maximale

- `items.min_selling_price` : facultatif, produit **et** service, inférieur ou égal à `selling_price`.
- `organisations.max_line_discount_percent` : 0 à 100, défaut **0** (les remises sont désactivées tant que l'Admin n'a pas fixé un plafond). Borne d'une remise de ligne : de 0 à ce pourcentage du brut de la ligne (`prix × quantité`).
- Contrôle sur le **prix net unitaire HT** `(brut − remise) / quantité` ≥ prix minimum.
- Tous les rôles voient l'alerte. Sans la permission **`sales.override_price_limits`** (Manager et Admin par défaut), le serveur refuse (`PRICE_BELOW_MINIMUM`, `DISCOUNT_ABOVE_MAXIMUM`, 422). Avec elle, la vente passe après confirmation explicite, et chaque dépassement est tracé dans l'`Activity_Log` (qui, ligne, prix minimum, prix réel). Total : **50 permissions**. La permission est créée avec le module Ventes.

### 5. Devise

XOF uniquement, devises **jamais mélangées** dans une même organisation. Provision minimale :

- table **`currencies`** (`code` CHAR(3), `name`, `symbol`, `decimals`, `is_active`), XOF seul en données de départ (0 décimale) ;
- `organisations.currency_code` en clé étrangère vers `currencies`, XOF par défaut, non modifiable dans l'interface et dès qu'un document existe ;
- `currency_code` sur les documents (photographie) ;
- service `Money` unique pour arrondi et formatage.

Pas de `exchange_rate`, pas de devises mélangées. Ajouter une devise pour toute une organisation = une ligne dans `currencies` + son activation par le SuperAdmin.

### 6. Modèles de documents (impression)

Pages **dessinées en code front** et imprimées par le navigateur (`PRODUCT.md` ne parle plus de « PDF »). **Cinq emplacements** : `invoice_a4` (facture et proforma), `invoice_double`, `ticket_thermal` (80 mm), `delivery_note`, `purchase_order`. Plusieurs modèles possibles par emplacement.

- Table **`document_templates`** (`key`, `slot`, `label`, `is_default`, `is_active`), gérée par le SuperAdmin (interface au module Plateforme). Les modèles par défaut ne peuvent pas être retirés.
- Choix de l'organisation : table **`document_layouts`** (`organisation_id`, `slot`, `template_key` nullable, `show_header`, `show_footer`).
- Repli : si la clé choisie est retirée ou si le composant est absent du front, le modèle par défaut de l'emplacement s'applique.
- La base ne stocke que des clés. `organisations.template_name` est supprimé.

### 7. Logos, en-tête, pied de page

Deux images par organisation (`organisations.logo_header_path`, `logo_footer_path`, remplaçant `logo`), par **envoi de fichier uniquement** (pas de lien collé : risque d'accès au réseau interne). PNG / JPEG / WebP, taille maximale ; **pas de SVG**. Stockage privé servi par un endpoint authentifié (détails à `OrganisationController`). L'Admin règle, par emplacement, l'en-tête, le pied ou les deux (`document_layouts`). Les textes d'en-tête et de pied restent dans `document_header` / `document_footer` (JSON). `thermal_print_logo` reste.

### 8. Article

- Même formulaire pour produit et service. **Produit** : `reference` (saisie à la main, unique dans l'organisation) et groupe d'articles **obligatoires**. **Service** : ni l'un ni l'autre.
- `items.item_group_id` est **facultatif** en base ; la règle « produit : groupe obligatoire » est appliquée par le serveur.
- `Uncategorised` reste un vrai groupe de repli, caché de la liste du formulaire de création, **accepté** par le serveur.
- `items.type` est **immuable** dès la création.
- Les rapports par groupe ignorent les services ; un rapport distinct pour les services s'ajoute à la liste des rapports.
- L'import CSV nomme un groupe existant pour un produit ; la colonne `reference` s'ajoute.

### 9. Figé à l'émission

La vente (et le proforma) conserve une copie de l'identité du vendeur (organisation et entrepôt) et du client (colonnes JSON `seller_snapshot`, `customer_snapshot`) ; chaque ligne conserve sa désignation (`item_name`) et sa taxe (`tax_rate`, `tax_type_name`). Une réimpression ne change jamais un document émis.

### 10. Exercice fiscal

L'exercice est un verrou dans le temps (aucune écriture financière dans un exercice clos). Il ne participe **pas** à la numérotation : la série est liée à l'année **civile**.

- **Mode `simple` par défaut** pour toutes les organisations ; seul le SuperAdmin peut passer une organisation en `managed`.
- **Mode `simple`** : l'exercice est créé à la première écriture financière de la période (du dernier anniversaire de `fiscal_year_start` à la veille du suivant, nommé « Exercice AAAA » ; un 29 février devient le 28), et, dans la même transaction, tous les exercices précédents encore ouverts dont la date de fin est passée sont clos. Pas de tâche planifiée : l'hébergement visé est modeste (ADR-005) et un cron arrêté bloquerait les ventes.
- **Mode `managed`** : l'Admin ouvre et clôt les exercices (`fiscal_years.manage`) ; sans exercice ouvert qui couvre la date, aucune écriture financière n'est possible (`FISCAL_YEAR_CLOSED`).
- Un exercice **clos** qui couvre la date reste un refus : on ne crée pas d'exercice par-dessus.
- La **suppression d'un proforma non converti** n'est pas bloquée par la clôture (aucun effet sur le stock ni sur les comptes) ; sa création passe par le contrôle.
- La date d'un document est toujours celle du jour : la clôture protège les données déjà existantes, elle ne bloque pas les nouvelles ventes d'une nouvelle période.

### 11. Environnement

Production : **MySQL 8+**, PHP 8.3+. Développement et tests sur **MySQL local** (base de test séparée) : SQLite ignore `lockForUpdate` et n'a pas les mêmes règles de casse et de clés étrangères. La concurrence de la numérotation se teste avec deux connexions (à valider à l'écriture du test).

## Alternatives écartées

- **Compteur lié au préfixe** : un changement de préfixe aurait créé des séries parallèles, donc des numéros qui se chevauchent.
- **Remise globale** : demandait une répartition au prorata sur les lignes pour calculer la TVA par taux.
- **TVA par ligne** : la somme des TVA de lignes peut différer de quelques francs de la TVA par taux.
- **Table `invoices`** : aucune donnée propre une fois le numéro porté par la vente.
- **Lien d'image collé** : risque d'accès au réseau interne, lien qui peut mourir à l'impression.
- **Année « aucune » dans le numéro** : avec une remise à zéro annuelle, `FAC-00001` reviendrait chaque année.
- **Pas d'incrémentation > 1 sur les factures** : des trous ressemblent à des factures supprimées pour un contrôleur.
- **Multi-devise dans une même organisation** : chantier lourd (marge, valeur du stock, rapports), non retenu.

## Conséquences

**Positives** : numérotation sans trou ni doublon, format figé et traçable, une seule source pour les montants et le pied de facture, devise extensible par organisation sans toucher au code des ventes.

**Négatives / risques** :

- Le préfixe est obligatoire à la création d'un entrepôt, et deux entrepôts ne peuvent pas partager un préfixe de proforma.
- `scope_id` n'est pas une clé étrangère.
- Le verrou du compteur sérialise les ventes d'un même entrepôt : mitigé par la prise du numéro en dernière étape.
- `PRODUCT.md`, `context.md`, `system-design.md`, les README et les ADR-001/005 ont été alignés sur cet ADR en Session 6 (MySQL partout, 9 rapports, 50 permissions). La 50e permission, `sales.override_price_limits`, sera ajoutée à l'ADR-003, aux seeders et à `lang/` avec le module Ventes.

## Points ouverts

1. **Validation comptable** (comptable ou administration fiscale) : TVA arrondie par taux, série de numérotation par entrepôt, continuité de la série des ventes.
2. Prix utilisés **à la conversion d'un proforma** : ceux du proforma ou les prix actuels ? Contrôle du prix minimum et du stock à re-vérifier. À trancher au module Ventes.
3. Nom et parcours de confirmation de la permission de dépassement : à préciser au module Ventes.
4. Interface de gestion des modèles (SuperAdmin) : module Plateforme.
5. Choix PDF / impression navigateur : l'impression par le navigateur est retenue ; à confirmer au module Ventes après essai du ticket 80 mm.
