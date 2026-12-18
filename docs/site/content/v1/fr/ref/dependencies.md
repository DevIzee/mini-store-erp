---
updated: 2026-12-04
verified: 2026-12-04
---
Les bibliothèques sur lesquelles le projet s'appuie, pourquoi chacune est là, et comment les mettre à jour sans mauvaise surprise. Les versions sont celles des fichiers de verrouillage (`composer.lock`, `package-lock.json`, `pnpm-lock.yaml`).

## Back-end : PHP (Composer)

| Dépendance | Version installée | Rôle | Si on la retire |
|---|---|---|---|
| `laravel/framework` | 13.15 | Le framework de l'API | Plus d'application |
| `laravel/sanctum` | 4.3 | Connexion par session et cookie pour l'interface | Plus de connexion |
| `laravel/tinker` | 3.0 | Console interactive pour essayer du code | Aucun effet sur l'application |
| `brick/math` | 0.14 | Calculs décimaux exacts du service `Money` | Plus d'arrondi ni de calcul de montants |

La contrainte de `brick/math` est **`^0.14`** : elle est déclarée explicitement dans `composer.json`, et la bibliothèque `ramsey/uuid` (dépendance de Laravel) n'accepte pas les versions suivantes. Ne la relâchez pas sans vérifier ce point.

### Outils de développement

| Dépendance | Version installée | Rôle |
|---|---|---|
| `phpunit/phpunit` | 12.5 | Lancer les tests |
| `laravel/pint` | 1.29 | Formater le code |
| `squizlabs/php_codesniffer` | 4.0 | Vérifier le style (PSR-12) |
| `fakerphp/faker` | 1.24 | Fausses données pour les tests |
| `mockery/mockery` | 1.6 | Doublures pour les tests |
| `nunomaduro/collision` | 8.9 | Affichage lisible des erreurs en console |
| `laravel/pail` | 1.2 | Lecture des journaux en direct |
| `laravel/pao` | 1.1 | Sortie des outils de test adaptée aux assistants |

## Back-end : assets (npm)

Ces paquets ne servent qu'à compiler la page d'accueil de Laravel : l'API n'en a pas besoin.

| Dépendance | Version installée | Rôle |
|---|---|---|
| `vite` | 8.3 | Compilateur d'assets |
| `laravel-vite-plugin` | 3.2 | Liaison entre Laravel et Vite |
| `tailwindcss`, `@tailwindcss/vite` | 4.3 | Styles de la page d'accueil |
| `concurrently` | 9.2 | Lancer plusieurs commandes à la fois (`composer run dev`) |

## Front-end (pnpm)

| Dépendance | Version installée | Rôle |
|---|---|---|
| `vue` | 3.5 | Le framework de l'interface |
| `vite` | 8.0 | Serveur de développement et compilation |
| `@vitejs/plugin-vue` | 6.0 | Lecture des fichiers `.vue` par Vite |

## Règles

- **Les fichiers de verrouillage sont versionnés** (`composer.lock`, `package-lock.json`, `pnpm-lock.yaml`) : ils garantissent que tout le monde installe les mêmes versions.
- **Les scripts d'installation npm sont désactivés** dans le back-end (`ignore-scripts=true` dans `backend/.npmrc`), par précaution contre les paquets malveillants. L'audit des vulnérabilités est activé (`audit=true`).
- **Ajouter une dépendance** exige une justification : comparer avec le code maison, vérifier la documentation officielle et la version.
- **Mettre à jour** : une dépendance à la fois, suivie de la suite de tests complète.

```bash title="backend/"
composer outdated        # voir ce qui a une version plus récente
composer audit           # chercher des vulnérabilités connues
php artisan test         # après chaque mise à jour
```

:::note Laravel 13
La mise à jour du framework change aussi ses dépendances de première partie (Sanctum, Tinker, Pint…). Lisez le guide de mise à jour officiel de Laravel avant de la faire, puis lancez tous les tests.
:::
