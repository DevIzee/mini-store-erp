---
updated: 2026-12-04
---
Pas à pas pour ajouter une fonctionnalité sans casser l'existant. La méthode suit les règles du projet (`docs/agent_instructions.md`) : expliquer, valider, écrire un test qui échoue, faire passer le test.

## Avant de coder

:::steps
1. **Décrire la fonctionnalité en quatre points** : ce qui sera codé, pourquoi (la règle ou le document qui l'exige), ce que cela apporte tout de suite, et ce que cela prépare. Attendre la validation du propriétaire avant d'écrire le code.
2. **Lire le contexte** : `docs/handoff.md`, la partie concernée de `docs/context.md` et les fiches `docs/adr/` liées. Utiliser le vocabulaire du glossaire (`Item`, `Warehouse`, `Sale`…), jamais `Article`, `Product` ou `Order` dans le code.
3. **Chercher une solution existante** : une librairie fiable couvre-t-elle déjà le besoin, même en partie ? Comparer trois options (l'utiliser telle quelle, la personnaliser, coder soi-même), vérifier sa documentation officielle et sa version. Toute nouvelle dépendance se justifie.
4. **Choisir le module** : il ne peut dépendre que de modules en dessous de lui (voir [Modules](page:architecture/modules)).
:::

## Écrire le code, par petites tranches

Procédez par **tranches verticales** : un comportement à la fois, du test à l'API.

:::steps
1. **Test qui échoue.** Écrivez le test d'un seul comportement, lancez-le et constatez qu'il échoue.
2. **Migration.** Colonne `organisation_id` pour toute table d'organisation, index dont la **première colonne est `organisation_id`**, méthode `down()` symétrique. Un nom d'index de plus de 64 caractères doit être donné explicitement (limite de MySQL).
3. **Modèle.** Ajoutez `BelongsToTenant` si le modèle appartient à une organisation, déclarez sa fabrique avec `newFactory()`, et créez la fabrique de test.
4. **Code minimal.** Une classe `FormRequest` pour valider, un contrôleur léger, une `Resource` pour la réponse, `ApiResponse` pour l'enveloppe, la route dans le fichier `routes.php` du module.
5. **Messages.** Chaque texte visible dans `lang/en/` **et** `lang/fr/`.
6. **Lancez** `php artisan test` : tout doit passer, pas seulement votre test.
:::

Le fichier `routes.php` d'un module est inclus dans le groupe protégé de `backend/routes/api.php` : il n'a besoin ni du préfixe `/api/v1`, ni de `auth:sanctum`, ni de `set.tenant`.

```php title="Modèle de route et de contrôleur (à adapter ; non exécuté tel quel)"
// app/Modules/Core/routes.php
Route::get('warehouses/{id}', [WarehouseController::class, 'show']);

// WarehouseController
/**
 * Retourne un entrepôt de l'organisation courante.
 * Sortie : 200 { success, data }. Erreurs : 404 NOT_FOUND (inexistant ou d'une autre organisation).
 */
public function show(int $id): JsonResponse
{
    return ApiResponse::success(new WarehouseResource(Warehouse::findOrFail($id)));
}
```

Le `404` d'un entrepôt d'une autre organisation vient du filtre `BelongsToTenant` : n'ajoutez aucun contrôle à la main.

:::note Listes et pagination
La règle du projet impose de **paginer toute route qui renvoie une liste** (20 par page par défaut, 100 au maximum), avec un bloc `meta`. L'assistant de pagination n'existe pas encore : la première liste devra le créer.
:::

## Si la fonctionnalité demande une permission

La permission doit être déclarée à **cinq endroits**, puis comparée :

| Où | Quoi |
|---|---|
| `backend/database/seeders/PermissionSeeder.php` | La liste des permissions |
| `backend/lang/fr/permissions.php` et `backend/lang/en/permissions.php` | Le libellé de chaque permission |
| `backend/database/seeders/OrganisationSeeder.php` | Les rôles qui l'ont par défaut |
| `docs/context.md` | La liste et la matrice par défaut (le propriétaire le modifie : proposez le texte) |
| `docs/adr/ADR-003-permission-system.md` | La liste des permissions |

Aucun mécanisme de contrôle d'une permission n'existe encore dans les routes (voir [Back-end](page:dev/backend)) : si votre fonctionnalité en a besoin, c'est le moment de le proposer.

## Les tests à écrire

- Le **comportement attendu** (cas normal et cas d'erreur, avec le code d'erreur de l'API).
- L'**isolation entre organisations** : créez deux organisations et vérifiez qu'une ressource de l'une renvoie `404` pour l'autre.
- Les **messages dans les deux langues**, si la fonctionnalité en produit.
- Les **cas limites** de la règle métier (un trou dans une numérotation, un arrondi…).

## Terminer proprement

| Vérification | Comment |
|---|---|
| Tous les tests passent | `php artisan test` |
| Le style est propre | `vendor/bin/pint` puis `vendor/bin/phpcs` |
| Aucun secret ni texte en dur | Relecture ; les accès vont dans `.env` |
| Documentation à jour | Cette documentation (la page concernée, **en français**), puis `docs/handoff.md` |
| Règle métier nouvelle | Proposer le texte pour `docs/context.md` au propriétaire |

Message de validation (commit) au format « type(portée): description », par exemple `feat(core): contrôleur des entrepôts` ou `fix(core): …`, `test(core): …`, `docs: …`.
