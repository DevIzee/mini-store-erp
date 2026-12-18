---
updated: 2026-12-04
verified: 2026-12-04
---
Les problèmes déjà rencontrés pendant le développement, avec leur cause et leur solution. Les messages sont recopiés tels qu'ils apparaissent.

## Installation et base de données

| Symptôme | Cause | Solution |
|---|---|---|
| `could not find driver` | L'extension `pdo_mysql` n'est pas activée dans le PHP utilisé en ligne de commande | L'activer dans le `php.ini` de ce PHP, puis rouvrir le terminal |
| `Access denied for user` | `DB_USERNAME` ou `DB_PASSWORD` incorrects | Corriger `backend/.env`, puis `php artisan config:clear` |
| `Unknown database` | La base n'existe pas | La créer dans phpMyAdmin (voir [Installation](page:start/install)) |
| `SQLSTATE[42000] … 1059 … identificateur … trop long` à la migration | Le nom d'index généré par Laravel dépasse les 64 caractères de MySQL | Donner un nom explicite à l'index dans la migration (deuxième argument de `unique()` ou `index()`) |
| Les tests effacent vos données de développement | Les tests pointent sur la mauvaise base | Vérifier `DB_DATABASE` dans `phpunit.xml` : `mini_store_erp_test` |
| Modification de `.env` sans effet | La configuration est en cache | `php artisan config:clear` |

## Connexion et API

| Symptôme | Cause | Solution |
|---|---|---|
| `RuntimeException: Session store not set on request` à la connexion | Le groupe de middleware `api` ne démarre pas la session | Vérifier que `bootstrap/app.php` appelle `$middleware->statefulApi()` |
| La connexion répond sans session malgré un bon mot de passe | La requête ne vient pas d'un domaine « stateful » | Envoyer un en-tête `Origin` ou `Referer` correspondant à `SANCTUM_STATEFUL_DOMAINS` (`localhost` par défaut) |
| `Method Illuminate\Auth\RequestGuard::logout does not exist` | Sous `auth:sanctum`, la garde par défaut est `sanctum`, qui n'a pas de `logout()` | Utiliser `Auth::guard('web')->logout()` |
| Erreur 419 `CSRF_TOKEN_MISMATCH` depuis l'interface | Jeton CSRF absent ou expiré | Redemander `GET /sanctum/csrf-cookie`, puis rejouer la requête |
| Erreur 401 `SESSION_EXPIRED` alors que l'utilisateur est connecté | L'organisation n'est plus en session | Se reconnecter |

## Langues et messages

| Symptôme | Cause | Solution |
|---|---|---|
| Un message d'erreur 401 sort dans la mauvaise langue | `SetLocale` s'exécutait après `auth:sanctum` | Vérifier `prependToPriorityList(AuthenticatesRequests::class, SetLocale::class)` dans `bootstrap/app.php` |
| Un test qui compare un message échoue parce qu'il est en français | `users.language` (français par défaut dans la fabrique) l'emporte sur `Accept-Language` | Créer l'utilisateur de test avec une langue explicite, par exemple `asUserOf($org, 'en')` |
| Une clé de traduction s'affiche telle quelle (`errors.xxx`) | La clé manque dans `lang/en/` ou `lang/fr/` | L'ajouter dans les **deux** fichiers |

## Tests

| Symptôme | Cause | Solution |
|---|---|---|
| Tous les tests passent en « WARN » avec `The use statement with non-compound name 'Throwable' has no effect` | `bootstrap/app.php` n'a pas de namespace : `use Throwable;` y est inutile | Retirer cette ligne `use` ; `Throwable` se résout seul |
| Un test de déconnexion échoue sur `assertGuest()` | La garde `sanctum` garde l'utilisateur en cache pendant la requête | Écrire `assertGuest('web')` |
| Une route d'API de test renvoie 401 | La requête n'a pas l'en-tête `Referer: http://localhost` | Utiliser `asUserOf()`, qui l'ajoute |
| Un test créé avant l'appel renvoie une organisation vide | Le contexte d'organisation est lié par la requête | Créer toutes les données du test **avant** la requête |

## Si rien de ce qui précède ne correspond

:::steps
1. Relancez la suite complète : `php artisan test`. Notez les premiers échecs.
2. Lisez le début du message d'erreur, pas la fin : la cause est presque toujours à la première ligne.
3. Regardez les journaux : `backend/storage/logs/laravel.log`.
4. Vérifiez `docs/handoff.md` : la dernière séance a pu laisser un changement à moitié fait.
:::
