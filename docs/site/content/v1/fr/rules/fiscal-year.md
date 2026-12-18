---
updated: 2026-12-04
verified: 2026-12-04
---
Un exercice fiscal est une période de comptabilité, en général une année, qui est soit **ouverte**, soit **close**. Cette page explique à quoi il sert, quand il est créé et clos, et quelles écritures il bloque.

:::tip Statut
Le contrôle (`CheckFiscalYear`), la création automatique et la clôture automatique sont **codés et testés**. L'écran de gestion manuelle des exercices viendra avec les contrôleurs du module Core.
:::

## À quoi sert un exercice

- **Verrouiller le temps** : aucune écriture financière (vente, mouvement de stock, réconciliation, bon de commande) n'est possible dans un exercice clos. Les chiffres d'une année terminée ne bougent plus.
- **Classer les documents** : chaque document financier porte l'identifiant de son exercice, ce qui sert aux rapports par période.

L'exercice ne sert **pas à numéroter** : les séries de numéros suivent l'année civile (voir [Numérotation des documents](page:rules/numbering)).

:::note La date est toujours celle du jour
Un document est toujours créé à la date du jour : on ne peut pas antidater. Un nouveau document ne tombe donc jamais dans un ancien exercice. La clôture protège les données déjà enregistrées ; elle ne bloque pas les ventes de la nouvelle période.
:::

## Les deux modes

Le mode est un réglage de l'organisation (`fiscal_year_mode`). **Toutes les organisations sont en mode `simple` par défaut.** Seul le SuperAdmin peut passer une organisation en `managed` : ce n'est pas un réglage de l'Admin.

| Mode | Qui gère les exercices | Pour qui |
|---|---|---|
| `simple` | Personne : tout est automatique | Petites boutiques |
| `managed` | L'Admin ouvre et clôt lui-même les exercices (permission `fiscal_years.manage`) | Organisations suivies par un comptable |

## Ce que fait le contrôle

Avant chaque écriture financière, le middleware compare la date du jour (dans le **fuseau de l'organisation**) aux exercices de l'organisation.

| Situation | Mode `simple` | Mode `managed` |
|---|---|---|
| Un exercice **ouvert** couvre la date | L'écriture passe | L'écriture passe |
| Seuls des exercices **clos** couvrent la date | Refus, rien n'est créé | Refus |
| **Aucun** exercice ne couvre la date | L'exercice est créé, les anciens sont clos | Refus |

Un refus renvoie l'erreur `FISCAL_YEAR_CLOSED` (code HTTP 422). Un exercice clos reste clos : l'application ne crée jamais un nouvel exercice par-dessus.

## Création et clôture automatiques (mode `simple`)

À la première écriture financière d'une nouvelle période, l'application, dans **une seule transaction** :

:::steps
1. crée l'exercice qui couvre la date du jour ;
2. clôt tous les exercices précédents encore ouverts dont la date de fin est passée.
:::

Si l'une des deux écritures échoue, l'autre est annulée. Deux requêtes simultanées qui veulent créer le même exercice sont protégées par l'unicité (organisation, nom) : la seconde relit l'exercice créé par la première.

:::note Pas de tâche planifiée
La création et la clôture se font à la première écriture, pas à minuit. L'hébergement visé est modeste et une tâche planifiée arrêtée bloquerait les ventes. Ici, rien ne peut tomber en panne.
:::

### Dates de l'exercice créé

L'exercice commence au **dernier anniversaire** du jour et du mois de `fiscal_year_start`, et se termine la veille de l'anniversaire suivant. Son nom est « Exercice AAAA », d'après l'année de début.

| `fiscal_year_start` | Date du jour | Exercice créé |
|---|---|---|
| 1er janvier | 15 novembre 2026 | « Exercice 2026 » : du 01/01/2026 au 31/12/2026 |
| 1er juillet | 15 novembre 2026 | « Exercice 2026 » : du 01/07/2026 au 30/06/2027 |
| 1er juillet | 15 mars 2027 | « Exercice 2026 » : du 01/07/2026 au 30/06/2027 (le même exercice) |

Un début au 29 février devient le 28 février les années non bissextiles.

## Utiliser le contrôle dans une route

```php title="Exemple (route financière)"
Route::middleware(['auth:sanctum', 'set.tenant', 'check.fiscal'])->group(function () {
    // routes qui écrivent des documents financiers
});
```

- `check.fiscal` doit venir **après** `set.tenant` : il lit le tenant courant.
- Il ajoute `current_fiscal_year_id` à la requête : lisez cette valeur dans le contrôleur au lieu de refaire la recherche.
- Il ne s'applique pas au catalogue, aux tiers, aux utilisateurs ni aux paramètres.

:::note Décidé, pas encore codé
La **suppression** d'un proforma non converti sera exemptée de ce contrôle : il n'a aucun effet sur le stock ni sur les comptes. Sa création, elle, passe par le contrôle. Cette règle sera appliquée au module Ventes.
:::

## Vérifier

```bash title="backend/"
php artisan test --filter=CheckFiscalYearTest
```
