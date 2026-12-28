---
updated: 2026-12-04
verified: 2026-12-04
---

Vue d'ensemble des composants de mini-store-erp et de la façon dont une requête les traverse.

## Les trois composants

| Composant               | Technologie                                 | Rôle                                                                  |
| ----------------------- | ------------------------------------------- | --------------------------------------------------------------------- |
| Interface (`frontend/`) | Vue 3 et Vite, application d'une seule page | Affiche les écrans selon les permissions de l'utilisateur             |
| API (`backend/`)        | Laravel 13, routes sous `/api/v1/`          | Applique les règles métier et les permissions                         |
| Base de données         | MySQL                                       | Stocke toutes les données, partagées entre organisations mais isolées |

L'interface n'accède jamais à la base : tout passe par l'API. Elles sont destinées à tourner sur deux domaines distincts, d'où une configuration stricte des origines autorisées (CORS) à faire avant le déploiement.

## Le trajet d'une requête

```mermaid
flowchart TD
  A["Requête de l'interface"] --> B["Session et protection CSRF (Sanctum)"]
  B --> C["SetLocale : langue de la réponse"]
  C --> D["auth:sanctum : l'utilisateur est-il connecté ?"]
  D --> E["set.tenant : quelle organisation ?"]
  E --> F["check.fiscal : exercice ouvert (routes financières)"]
  F --> G["Contrôleur et règles métier"]
  G --> H["ApiResponse : enveloppe de succès ou d'erreur"]
```

Chaque étape peut arrêter la requête avec une erreur à code stable (voir le format ci-dessous). `check.fiscal` ne s'applique qu'aux routes qui écrivent un document financier.

## Le format des réponses

Toutes les réponses de l'API ont la même forme.

```json title="Succès"
{ "success": true, "data": { "...": "..." } }
```

```json title="Erreur"
{
  "success": false,
  "error": "FISCAL_YEAR_CLOSED",
  "message": "No open fiscal year. Create or open one before continuing."
}
```

L'interface se fie au champ `error` (un code stable en majuscules), **jamais au texte de `message`**, qui est traduit selon la langue de l'utilisateur. Une erreur de validation ajoute un champ `errors` détaillé par champ.

## Décisions structurantes

:::note Une base partagée, des données isolées
Toutes les organisations clientes ([[multi-tenant]]) partagent la même base. Chaque table métier porte une colonne `organisation_id`, et un filtre automatique ajouté à chaque modèle (`BelongsToTenant`) limite chaque requête à l'organisation courante. Une seule migration met à jour tous les clients, et une seule sauvegarde suffit. Le risque est un oubli du filtre : c'est pourquoi chaque test crée deux organisations et vérifie qu'une ressource de l'une renvoie `404` pour l'autre.
:::

:::note Connexion par session et cookie
L'interface se connecte avec le mode « SPA » de Laravel Sanctum : un cookie de session que le JavaScript ne peut pas lire. À la connexion, l'organisation et les permissions de l'utilisateur sont mises en session, ce qui évite une requête à chaque appel. Conséquence : si les permissions d'un rôle changent, les sessions déjà ouvertes doivent être invalidées (prévu, pas encore codé).
:::

:::note Permissions à plat
Les permissions d'un rôle sont stockées directement, sans héritage calculé : on voit dans la table ce qu'un rôle peut faire. Chaque organisation peut personnaliser ses rôles. La hiérarchie des rôles ne sert qu'à des règles précises (par exemple qui peut supprimer un proforma), pas à calculer les droits.
:::

:::note Modules rangés par domaine
Le code est organisé par module métier (`app/Modules/{Module}`) et non par type de fichier : tout ce qui concerne les ventes se trouve au même endroit. Voir [Modules](page:architecture/modules).
:::

:::note Traitements différés dans la base
La file d'attente utilise la base de données (aucun service supplémentaire, adapté aux hébergements modestes). Elle pourra passer à Redis par un simple changement de configuration. Aucun traitement différé n'est codé aujourd'hui.
:::

:::note Numérotation, montants et devise
Les numéros de documents, les arrondis, la devise et l'exercice fiscal suivent des règles précises : voir le groupe « Règles métier ».
:::

## Pas encore en place

- La configuration CORS (origines autorisées).
- La garde séparée du SuperAdmin, avec liste blanche d'adresses IP.
- Les journaux d'audit (qui a fait quoi, connexions).
- L'invalidation des sessions quand les permissions d'un rôle changent.

Pour le détail du code, continuez avec [la structure du dépôt](page:architecture/repo-structure) et [la base de données](page:architecture/database).
