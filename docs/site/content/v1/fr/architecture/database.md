---
updated: 2026-12-04
verified: 2026-12-04
---
Modèle de données, et règles à respecter pour ne pas casser l'isolation entre organisations.

## Les relations principales

```mermaid
erDiagram
  ORGANISATIONS ||--o{ USERS : emploie
  ORGANISATIONS ||--o{ WAREHOUSES : possede
  ORGANISATIONS ||--o{ ROLES : definit
  ORGANISATIONS ||--o{ FISCAL_YEARS : a
  ORGANISATIONS ||--o{ SUBSCRIPTIONS : souscrit
  ORGANISATIONS }o--|| CURRENCIES : "compte en"
  ROLES ||--o{ USERS : attribue
  ROLES }o--o{ PERMISSIONS : accorde
  WAREHOUSES |o--o{ USERS : affecte
  PLANS ||--o{ SUBSCRIPTIONS : propose
  SUBSCRIPTIONS ||--o{ PAYMENTS : recoit
```

## Les tables déjà créées

| Table | Rôle | Clé d'organisation |
|---|---|---|
| `organisations` | Le client lui-même (identité, réglages, numérotation) | — (c'est le tenant) |
| `users` | Utilisateurs, avec rôle et entrepôt | `organisation_id` |
| `roles` | Les quatre rôles par défaut de chaque organisation | `organisation_id` |
| `permissions` | Catalogue des droits atomiques (partagé) | — |
| `role_permissions` | Droits accordés à chaque rôle | via `roles` |
| `warehouses` | Entrepôts, avec les préfixes de numérotation | `organisation_id` |
| `fiscal_years` | Exercices fiscaux | `organisation_id` |
| `document_sequences` | Compteurs de numérotation | `organisation_id` |
| `tax_types`, `taxes` | Types de taxe et taxes | `organisation_id` |
| `subscriptions`, `payments` | Abonnement et paiements de l'organisation | `organisation_id` |
| `plans` | Forfaits proposés par la plateforme (partagé) | — |
| `currencies` | Devises (partagé, XOF en v1) | — |
| `super_admins` | Comptes de la plateforme, hors organisations | — |
| `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens`, `password_reset_tokens` | Tables techniques de Laravel et de Sanctum | — |

Les tables des autres modules (articles, ventes, achats, stock, audit, import) sont conçues mais pas encore créées. Les ventes ajouteront notamment `sales`, `sale_lines`, `proformas` et les tables de totaux de TVA.

Pas encore créées non plus dans `Core` : `document_templates` et `document_layouts` (modèles d'impression).

## L'isolation entre organisations

:::critical Une organisation ne doit jamais voir les données d'une autre
Un oubli du filtre exposerait les données d'un client à un autre. Ces règles ne se négocient pas.
:::

1. Tout nouveau modèle qui appartient à une organisation utilise le trait `BelongsToTenant`. Il ajoute le filtre `organisation_id` à chaque requête et remplit la colonne à la création.
2. Tout index sur une table d'organisation **commence par `organisation_id`** : sinon les requêtes parcourent toute la table.
3. Les tests créent **deux organisations** et vérifient qu'une ressource de l'une renvoie `404` (jamais `403`, qui confirmerait son existence) pour l'autre.
4. Les données de test ne réutilisent jamais les identifiants d'une organisation à l'autre.

Exceptions assumées : `organisations` (c'est le tenant), `permissions`, `plans`, `currencies` et `super_admins` (partagés par toutes les organisations), et `document_sequences` (isolée par `organisation_id`, mais jamais lue directement : on passe par `DocumentNumberingService`). Les tables de lignes de documents n'ont pas d'`organisation_id` : leur isolation vient de l'en-tête (par exemple `sale_lines` passe par `sales`).

## Conventions des colonnes

| Sujet | Règle |
|---|---|
| Identifiants | Entier auto-incrémenté (`id`) |
| Montants | `DECIMAL(15,4)` partout, avec un code de devise ; XOF s'affiche sans décimale |
| Dates | Stockées en UTC. Une date métier (vente, stock) est une `DATE` ; un événement système est un `TIMESTAMP` |
| Valeurs à choix limité (statut, type) | `VARCHAR`, validé par l'application (aucune contrainte `CHECK` n'est créée aujourd'hui) |
| Suppression | Suppression douce (`deleted_at`) uniquement sur `organisations`, `warehouses` et `users`. Ailleurs : suppression définitive si jamais utilisé, désactivation (`is_active`) sinon |
| Clés étrangères | `RESTRICT` quand la suppression doit être refusée (par exemple un rôle encore utilisé) |

## Pièges

:::warning Noms d'index trop longs
MySQL limite les noms d'index à 64 caractères. Laravel les génère à partir des colonnes : un index composite long dépasse la limite et la migration échoue. Donnez un nom explicite, comme `doc_seq_org_type_scope_year_unique`.
:::

:::warning Modifier les migrations existantes
Tant que rien n'est déployé, les migrations existantes sont modifiées en place, puis `php artisan migrate:fresh --seed` recrée tout. Après le premier déploiement, cette pratique sera interdite : chaque changement deviendra une nouvelle migration.
:::

Le schéma complet, colonne par colonne, est dans `docs/system-design.md`.
