---
updated: 2026-12-04
verified: 2026-12-04
---

Comment fonctionne le back-end : l'API, la connexion, les rôles et permissions, les forfaits, et les conventions à suivre pour écrire du code cohérent.

## L'API

Toutes les routes sont sous `/api/v1/` et renvoient du JSON au même format : `{ "success": true, "data": … }` en cas de succès, `{ "success": false, "error": "CODE", "message": … }` en cas d'erreur.

Routes disponibles aujourd'hui :

| Méthode et route           | Accès    | Rôle                                   |
| -------------------------- | -------- | -------------------------------------- |
| `POST /api/v1/auth/login`  | Public   | Connexion par e-mail ou téléphone      |
| `POST /api/v1/auth/logout` | Connecté | Déconnexion                            |
| `GET /api/v1/auth/me`      | Connecté | Utilisateur courant et ses permissions |

Les routes des modules métier (articles, ventes, stock…) seront ajoutées avec leurs modules.

### Les codes d'erreur

Une erreur renvoie un code stable en majuscules. L'interface se fie à ce code, jamais au texte du message, qui est traduit.

| Code                  | HTTP | Signification                                                                     |
| --------------------- | ---- | --------------------------------------------------------------------------------- |
| `UNAUTHENTICATED`     | 401  | Pas connecté                                                                      |
| `SESSION_EXPIRED`     | 401  | Connecté, mais l'organisation n'est plus en session : se reconnecter              |
| `VALIDATION_ERROR`    | 422  | Données invalides ; le champ `errors` détaille chaque champ                       |
| `FISCAL_YEAR_CLOSED`  | 422  | Aucun exercice fiscal ouvert pour écrire un document financier                    |
| `FORBIDDEN`           | 403  | Droit insuffisant                                                                 |
| `NOT_FOUND`           | 404  | Route ou ressource introuvable (y compris une ressource d'une autre organisation) |
| `METHOD_NOT_ALLOWED`  | 405  | Mauvaise méthode HTTP (l'en-tête `Allow` est conservé)                            |
| `CSRF_TOKEN_MISMATCH` | 419  | Jeton CSRF absent ou expiré : redemander le cookie CSRF et rejouer                |
| `TOO_MANY_REQUESTS`   | 429  | Trop de requêtes (l'en-tête `Retry-After` est conservé)                           |
| `INTERNAL_ERROR`      | 500  | Erreur serveur, sans détail technique pour le client                              |
| `SERVICE_UNAVAILABLE` | 503  | Application en maintenance (`Retry-After` conservé)                               |

D'autres codes sont prévus avec les modules métier : `INSUFFICIENT_STOCK`, `PRICE_BELOW_MINIMUM`, `DISCOUNT_ABOVE_MAXIMUM`, `PAGINATION_LIMIT_EXCEEDED`.

### La langue des messages

Le middleware `SetLocale` choisit la langue : d'abord celle de l'utilisateur connecté (`users.language`), sinon l'en-tête `Accept-Language`, sinon la langue par défaut (`APP_LOCALE`). Les langues possibles sont `en` et `fr` (`config/app.php`, clé `supported_locales`).

## Authentification

L'interface se connecte par **session et cookie** (Sanctum, mode SPA), pas par jeton.

:::steps

1. L'interface demande le cookie CSRF : `GET /sanctum/csrf-cookie`.
2. Elle envoie `POST /api/v1/auth/login` avec le cookie, l'en-tête `X-XSRF-TOKEN` et une origine autorisée (domaine « stateful »).
3. Le serveur vérifie le mot de passe et que le compte est actif, régénère la session, puis y enregistre `tenant_id` (l'organisation) et `permissions`.
4. Les requêtes suivantes portent simplement le cookie de session.
   :::

```http title="Connexion"
POST /api/v1/auth/login
Content-Type: application/json
Accept: application/json
X-XSRF-TOKEN: <valeur du cookie XSRF-TOKEN>
Referer: http://localhost

{ "login": "caissier@example.test", "password": "<mot de passe>" }
```

```json title="Réponse 200 (extrait)"
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "name": "Caissier Test",
      "email": "caissier@example.test",
      "organisation_id": 1,
      "language": "fr",
      "timezone": "Africa/Abidjan",
      "role": { "id": 1, "name": "Operator", "hierarchy_level": 1 }
    },
    "permissions": ["sales.create", "sales.read"]
  }
}
```

```json title="Mauvais mot de passe : 422"
{
  "success": false,
  "error": "VALIDATION_ERROR",
  "message": "The submitted data is invalid.",
  "errors": { "login": ["Invalid credentials."] }
}
```

Un compte inactif reçoit **exactement la même réponse** qu'un mauvais mot de passe, pour ne pas révéler l'existence du compte. La route `GET /sanctum/csrf-cookie` est fournie par Sanctum : vérifiez-la avec `php artisan route:list --path=sanctum`.

### Limitation des tentatives

Le login est la seule route publique : il est limité par un compteur nommé `login`. Au-delà du seuil, l'API répond `429 TOO_MANY_REQUESTS` avec l'en-tête `Retry-After`, comme pour toute autre limite.

| Réglage         | Valeur                                        |
| --------------- | --------------------------------------------- |
| Variable        | `AUTH_LOGIN_MAX_ATTEMPTS` dans `backend/.env` |
| Défaut          | 5 tentatives par minute                       |
| Clé du compteur | identifiant saisi (minuscules) + adresse IP   |

```php title="AppServiceProvider (extrait)"
RateLimiter::for('login', function (Request $request) {
    $login = $request->input('login');
    $identifier = is_string($login) ? Str::lower($login) : '';

    return Limit::perMinute((int) config('auth.login_max_attempts'))
        ->by($identifier.'|'.$request->ip());
});
```

Le compteur est stocké dans le cache (`CACHE_STORE=database` en développement). Le middleware passe avant la validation : un `login` qui n'est pas une chaîne est donc limité par adresse IP seule.

:::warning Pas encore en place
La configuration CORS n'est pas faite : à traiter avant tout déploiement. La garde séparée du SuperAdmin n'est pas codée non plus.
:::

## Organisations et isolation

Le middleware `set.tenant` lit l'organisation en session et la rend disponible ; le filtre `BelongsToTenant` limite ensuite chaque requête à cette organisation. Toute route protégée utilise donc `auth:sanctum` puis `set.tenant`, dans cet ordre. Voir [Base de données](page:architecture/database).

## Rôles et permissions

Il y a quatre rôles par défaut, du plus bas au plus haut : `Operator` (niveau 1), `Lead_Operator` (2), `Manager` (3), `Admin` (4). Chaque organisation reçoit ces quatre rôles, avec des permissions que son Admin peut personnaliser. Une permission est un droit atomique nommé `<ressource>.<action>`, par exemple `sales.create` ou `stock.reconciliation`.

| Rôle          | Permissions par défaut |
| ------------- | ---------------------- |
| Operator      | 11                     |
| Lead_Operator | 21                     |
| Manager       | 45                     |
| Admin         | 49                     |

- Les permissions du rôle sont chargées **une fois à la connexion** et gardées en session. `User::hasPermission('sales.create')` lit cette liste, sans requête à la base.
- Les libellés des permissions ne sont pas en base : ils vivent dans `lang/{fr,en}/permissions.php`.
- Un Manager ou un Admin ne voit et ne gère que les utilisateurs et rôles de **rang strictement inférieur** au sien. Un seul Admin existe par organisation.

:::note Pas encore en place
Aucune route ne vérifie encore de permission : il n'y a ni garde (Gate) ni middleware de permission. Le premier contrôleur qui en a besoin devra le créer. Les contrôleurs `UserController` et `RoleController` (avec les tests d'élévation de privilèges) restent à écrire. Une 50e permission, `sales.override_price_limits`, est décidée mais sera créée avec le module Ventes.
:::

## Forfaits et abonnements

Les forfaits (`plans`) sont un catalogue de la plateforme. Une organisation souscrit un forfait ; l'abonnement en garde une **copie figée** (nom, prix, limites), donc modifier un forfait ne change jamais les abonnements existants. Une organisation n'a qu'un abonnement actif à la fois ; changer de forfait en crée un nouveau et marque l'ancien `replaced`.

| Forfait    | Prix mensuel (exemple) | Limites                      | Formats d'impression     |
| ---------- | ---------------------- | ---------------------------- | ------------------------ |
| Starter    | 10 000 XOF             | 3 utilisateurs, 1 entrepôt   | ticket, standard         |
| Pro        | 25 000 XOF             | 10 utilisateurs, 3 entrepôts | ticket, standard, double |
| Enterprise | 60 000 XOF             | illimité                     | ticket, standard, double |

Les prix sont des exemples de démonstration. En version 1, le SuperAdmin attribue les forfaits et enregistre les paiements (encaissés hors ligne) ; l'Admin consulte seulement. Les limites et les formats d'impression sont **stockés mais pas encore appliqués** : le blocage réel viendra en version 2.

## Conventions de code

- **Documentation du code** : chaque classe et méthode non triviale a un court commentaire (rôle, entrées, sorties, erreurs), qui explique le pourquoi plutôt que le comment.
- **Contrôleurs légers** : ils valident (via une classe `FormRequest`), appellent une action ou un service, et répondent par `ApiResponse`.
- **Réponses** : toujours par `ApiResponse::success(...)` ou `ApiResponse::error(...)`, jamais un `response()->json(...)` à la main.
- **Textes** : aucun message en dur. Une clé de traduction dans `lang/en/` **et** `lang/fr/`.
- **Mise en forme des données** : par une classe `Resource` (comme `UserResource`), pas à la main.
- **Pas de requête dans une boucle** : chargez les relations à l'avance (`with()`).
- **Style** : `vendor/bin/pint` et `vendor/bin/phpcs` (voir `backend/README.md`).

## Écrire un test d'API

Les tests simulent l'interface avec l'en-tête `Referer: http://localhost` (sinon Sanctum ne démarre pas la session) et créent leurs propres données, avec **deux organisations** quand l'isolation compte. La classe de base fournit `asUserOf($organisation, $langue)`, qui connecte un utilisateur de l'organisation.

```php title="Exemple : ressource d'une autre organisation"
$orgA = Organisation::factory()->create();
$orgB = Organisation::factory()->create();
$warehouseA = Warehouse::factory()->create(['organisation_id' => $orgA->id]);

$this->asUserOf($orgB)
    ->getJson("/api/v1/warehouses/{$warehouseA->id}")
    ->assertNotFound();
```

```bash title="backend/"
php artisan test                       # toute la suite
php artisan test --filter=AuthTest     # une classe
```

Quelques pièges de test sont listés dans la page [Reprise du projet](page:start/takeover).
