---
updated: 2026-12-04
---
Cette page est la première à lire quand on reprend le projet sans l'équipe d'origine.

## Les accès à demander

| Accès | À quoi il sert | Qui le donne |
|---|---|---|
| Dépôt Git | Code et historique | Le propriétaire du projet. Aujourd'hui, le code est dans un dépôt local : aucun dépôt en ligne n'est encore configuré |
| Hébergeur de l'application | Mise en ligne | Pas encore choisi : rien n'est déployé |
| Base de données de production | Données réelles des clients | Pas encore créée (la cible est MySQL) |
| Services externes (paiement, e-mail…) | Fonctions tierces | Aucun pour l'instant : l'e-mail est en mode journal et les paiements d'abonnement sont enregistrés à la main |

:::danger Aucun secret dans cette documentation
Les mots de passe, clés et jetons ne sont jamais écrits ici ni dans le dépôt. Le fichier `backend/.env` (qui contient les accès à la base) n'est pas versionné : le modèle de ses variables est `backend/.env.example`. Les identifiants de test du développement sont créés par le seeder `OrganisationSeeder` ; le mot de passe de test s'y trouve.
:::

## Les documents de travail du dépôt

Le dossier `docs/` contient la mémoire du projet. À lire dans cet ordre :

| Fichier | Ce qu'on y trouve |
|---|---|
| `docs/handoff.md` | L'état exact du projet, ce qui a changé, les dettes techniques et la suite. À lire en premier : il est mis à jour à chaque séance |
| `docs/context.md` | La source de vérité du domaine : glossaire, règles métier, permissions. Seul le propriétaire du projet le modifie |
| `docs/system-design.md` | Le schéma de la base de données, la carte des modules et les flux critiques |
| `docs/adr/` | Les décisions techniques, une fiche par décision (voir [[adr]]) : multi-tenancy, authentification, permissions, structure des modules, file d'attente, numérotation et devise |
| `docs/agent_instructions.md` | La méthode de travail imposée (expliquer avant de coder, tests d'abord, format d'API, traductions) |
| `PRODUCT.md` et `DESIGN.md` | L'identité du produit et le système de design |

Ce site (`docs/site`) explique l'ensemble pour des humains ; les fichiers ci-dessus restent la référence en cas de doute.

## Premiers pas, dans l'ordre

:::steps
1. Obtenir les accès ci-dessus.
2. Suivre [l'installation](page:start/install) et lancer les tests en local.
3. Lire `docs/handoff.md`, puis [l'architecture globale](page:architecture/overview) et [les points critiques](page:ref/critical).
4. Faire une petite modification de test en suivant [Ajouter une fonctionnalité](page:dev/add-feature).
:::

## Pièges connus

Ces erreurs ont déjà coûté du temps :

- **Les tests vident la base de test.** La commande `php artisan test` utilise la base `mini_store_erp_test`, jamais celle de développement. Ne lui donnez pas la base de développement.
- **MySQL limite les noms d'index à 64 caractères.** Un index composite long doit recevoir un nom explicite dans la migration, sinon la migration échoue.
- **La session de l'API demande `statefulApi()`.** Sans cet appel dans `bootstrap/app.php`, la connexion échoue avec « Session store not set on request ».
- **Sous `auth:sanctum`, la garde par défaut est `sanctum`.** Pour se déconnecter, utilisez `Auth::guard('web')->logout()`, pas `Auth::logout()`.
- **La langue de l'utilisateur l'emporte sur l'en-tête `Accept-Language`.** Un test qui compare des messages doit fixer la langue de l'utilisateur de test.
- **`bootstrap/app.php` n'a pas de namespace.** N'y ajoutez pas `use Throwable;` : PHP émet un avertissement qui fait passer tous les tests en « WARN ».
- **Un numéro de document se prend dans la transaction du document.** Voir [Numérotation des documents](page:rules/numbering).
- **Le formateur Markdown peut remplacer des `_` par des `*`** dans les fichiers `.md` (par exemple `Lead\*Operator`). C'est cosmétique, mais surprenant.
