---
updated: 2026-12-04
verified: 2026-12-04
---

Les endroits où une erreur coûte cher : fuite de données entre clients, montants faux, numéros de documents incohérents. Lisez cette page avant de toucher à l'un d'eux.

:::critical À ne jamais contourner
Ces points protègent les données des clients et la valeur légale des documents. Chacun a des tests : ne les supprimez pas pour faire passer une modification.
:::

## L'isolation entre organisations

- **Où** : `Traits/BelongsToTenant.php` et `Http/Middleware/SetTenantContext.php`, dans `app/Modules/Core/`.
- **Si on le casse** : une organisation voit les données d'une autre.
- **Règles** : tout modèle d'organisation utilise le trait ; tout index commence par `organisation_id` ; une ressource d'une autre organisation répond `404`, jamais `403`.
- **Comment vérifier** : `php artisan test --filter=TenantIsolationTest`. Voir [Base de données](page:architecture/database).

## La numérotation des documents

- **Où** : `Services/DocumentNumberingService.php`.
- **Si on le casse** : numéros en double ou avec des trous, ce qui est inacceptable pour des factures.
- **Règles** : le numéro se prend **dans la transaction qui crée le document** ; la table `document_sequences` n'est jamais lue ni écrite en dehors du service ; le format est figé dans la série.
- **Comment vérifier** : `php artisan test --filter=DocumentNumberingServiceTest`, et l'essai à deux terminaux décrit dans [Numérotation](page:rules/numbering) (un test automatique ne peut pas faire attendre deux processus).

## Les montants

- **Où** : `Services/Money.php`.
- **Si on le casse** : totaux qui ne s'additionnent pas, TVA fausse.
- **Règles** : jamais de nombre à virgule flottante pour un montant ; aucun `round()` ni `number_format()` en dehors de `Money` ; la TVA se calcule par taux sur la somme des bases.
- **Comment vérifier** : `php artisan test --filter=MoneyTest`. Voir [Devise et arrondis](page:rules/currency-rounding).

## L'exercice fiscal

- **Où** : `Http/Middleware/CheckFiscalYear.php`, après `set.tenant`.
- **Si on le casse** : on peut écrire des documents dans une période close, ou plus aucune vente n'est possible.
- **Règles** : ne l'appliquez qu'aux routes qui écrivent des documents financiers ; en mode `simple`, il crée et clôt les exercices tout seul.
- **Comment vérifier** : `php artisan test --filter=CheckFiscalYearTest`. Voir [Exercice fiscal](page:rules/fiscal-year).

## Les ventes sont définitives

- **Règle** : une vente validée ne se modifie ni ne se supprime jamais, et sa date est celle du jour. Chaque ligne garde une copie du taux de taxe, de la désignation de l'article, de l'identité du vendeur et du client.
- **Si on le casse** : une facture déjà remise au client change à la réimpression.
- **État** : décidé, appliqué avec le module Ventes. Voir [Proforma ou vente ?](page:rules/proforma-vs-sale).

## Les permissions et la session

- **Où** : `AuthController` (qui remplit la session) et `User::hasPermission()`.
- **Point d'attention** : les permissions sont copiées en session à la connexion. Si les permissions d'un rôle changent, les sessions déjà ouvertes gardent les anciennes tant qu'on ne les invalide pas. L'invalidation est prévue mais **pas encore codée**.
- **Règle** : le serveur vérifie toujours le droit. Cacher un bouton dans l'interface ne protège rien.

## La limitation des tentatives de connexion

- **Où** : `AppServiceProvider::configureRateLimiting()` et la route `POST /api/v1/auth/login` (middleware `throttle:login`).
- **Si on le casse** : un attaquant peut essayer des mots de passe sans limite.
- **Règles** : la clé du compteur est l'identifiant saisi (en minuscules) plus l'adresse IP, donc bloquer un compte ne bloque pas les autres. Toutes les tentatives comptent, réussies ou non. Le seuil vient de `AUTH_LOGIN_MAX_ATTEMPTS` (5 par minute par défaut), jamais écrit en dur.
- **Comment vérifier** : `php artisan test --filter=LoginRateLimitTest`.

## Les migrations

- Tant que rien n'est déployé, les migrations existantes sont modifiées en place puis la base est recréée (`php artisan migrate:fresh --seed`). **Après le premier déploiement, c'est interdit** : chaque changement devient une nouvelle migration qui ajoute des colonnes facultatives.
- `php artisan migrate:fresh` **efface toute la base** : ne le lancez jamais contre une base qui contient de vraies données.

## Les secrets

- Aucun mot de passe, clé ou jeton dans le dépôt : tout va dans `backend/.env` (non versionné).
- Une organisation, un compte de la plateforme ou un mot de passe de démonstration ne doit jamais exister en production : les seeders sont réservés au développement.

## Ce qui n'est pas encore protégé

Ces protections sont prévues mais absentes ; ne déployez pas sans elles.

| Manque                                          | Risque                                          |
| ----------------------------------------------- | ----------------------------------------------- |
| Configuration CORS                              | Appels à l'API depuis des sites non prévus      |
| Garde et liste blanche d'adresses du SuperAdmin | Accès non maîtrisé aux comptes de la plateforme |
| Journaux d'audit                                | Aucune trace de qui a fait quoi                 |
