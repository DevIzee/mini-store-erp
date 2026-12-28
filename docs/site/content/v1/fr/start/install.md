---
updated: 2026-12-04
---

Lancez le projet en local en quelques minutes : du clonage du dépôt aux tests qui passent.

:::note Ce qui a été vérifié
Les commandes `migrate:fresh --seed` et `php artisan test` ont été exécutées pendant le développement, sur MySQL (WAMP, Windows). Les autres commandes sont les commandes standard de Laravel : essayez la procédure complète sur un clone neuf et corrigez cette page si elle diffère.
:::

## Prérequis

| Outil    | Version                                   | Pourquoi                                              |
| -------- | ----------------------------------------- | ----------------------------------------------------- |
| PHP      | 8.3 ou plus, avec l'extension `pdo_mysql` | Le back-end Laravel 13                                |
| Composer | Récent                                    | Installer les dépendances PHP                         |
| MySQL    | 8 ou plus                                 | Base de données, en développement comme en production |
| Node.js  | 20.19 ou plus (ou 22.12 ou plus)          | Vite, pour les assets du back-end et le front-end     |
| pnpm     | Récent                                    | Gestionnaire de paquets du front-end                  |
| Git      | Récent                                    | Récupérer le code                                     |

Le projet n'utilise plus SQLite : MySQL partout évite de découvrir en production des différences de comportement (verrous, casse, noms d'index).

## Démarrage rapide du back-end

:::steps

1. Installez les dépendances PHP.
2. Copiez le fichier de variables et générez la clé de l'application.
3. Créez **deux** bases MySQL vides (voir ci-dessous) et renseignez `DB_*` dans `backend/.env`.
4. Créez les tables et les données de démonstration.
5. Lancez le serveur.
   :::

:::tabs
::tab Git Bash, macOS, Linux

```bash title="backend/"
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

::tab PowerShell

```powershell title="backend/"
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

:::

L'étape 4 ne fonctionne qu'après avoir créé les bases et renseigné `backend/.env` : faites-le **avant** de lancer `migrate:fresh --seed`. Le serveur répond ensuite sur `http://127.0.0.1:8000`.

### Les deux bases MySQL

Créez-les dans phpMyAdmin (WAMP), avec l'interclassement `utf8mb4_unicode_ci` :

| Base                  | Usage                                        |
| --------------------- | -------------------------------------------- |
| `mini_store_erp`      | Développement : vos données de démonstration |
| `mini_store_erp_test` | Tests uniquement                             |

:::warning Les tests vident leur base
Chaque lancement de `php artisan test` **efface** la base de test. C'est pour cela qu'elle est séparée : `phpunit.xml` impose `mini_store_erp_test`, quelle que soit la valeur de `DB_DATABASE` dans votre `.env`.
:::

## Variables d'environnement

Le modèle est `backend/.env.example`. Variables à connaître :

| Variable                                            | Rôle                                                              | Valeur en développement                                          |
| --------------------------------------------------- | ----------------------------------------------------------------- | ---------------------------------------------------------------- |
| `APP_ENV`                                           | Environnement                                                     | `local`                                                          |
| `APP_DEBUG`                                         | Affiche les erreurs détaillées                                    | `true` en local, `false` en production                           |
| `APP_KEY`                                           | Clé de chiffrement de l'application                               | Générée par `php artisan key:generate`                           |
| `APP_LOCALE`                                        | Langue par défaut de l'API                                        | `en`                                                             |
| `DB_CONNECTION`                                     | Pilote de base de données                                         | `mysql`                                                          |
| `DB_HOST`, `DB_PORT`                                | Adresse de MySQL                                                  | `127.0.0.1`, `3306`                                              |
| `DB_DATABASE`                                       | Base de développement                                             | `mini_store_erp`                                                 |
| `DB_USERNAME`, `DB_PASSWORD`                        | Compte MySQL                                                      | Votre compte local (souvent `root`, sans mot de passe sous WAMP) |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Sessions, cache et file d'attente                                 | `database` (tables créées par les migrations)                    |
| `SANCTUM_STATEFUL_DOMAINS`                          | Domaines du front qui utilisent la session                        | Facultative en local : `localhost` est déjà accepté              |
| `AUTH_LOGIN_MAX_ATTEMPTS`                           | Tentatives de connexion par minute, par identifiant et adresse IP | `5`                                                              |

:::danger Ne versionnez jamais `.env`
Le fichier `backend/.env` contient les accès à la base et n'est pas versionné (il est dans `.gitignore`). Ne mettez de mot de passe réel que dans ce fichier, jamais dans `.env.example`.
:::

## Vérifier que tout fonctionne

```bash title="backend/"
php artisan config:clear
php artisan test
```

Tous les tests doivent passer. Vous pouvez aussi lister les routes d'authentification :

```bash title="backend/"
php artisan route:list --path=auth
```

Les données de démonstration créent une organisation « Boutique Test » avec quatre utilisateurs, un par rôle. Le mot de passe de test est défini dans `backend/database/seeders/OrganisationSeeder.php`.

| E-mail              | Rôle                                                 |
| ------------------- | ---------------------------------------------------- |
| `operator@test.com` | Operator (rattaché à l'entrepôt « Dépôt Principal ») |
| `lead@test.com`     | Lead_Operator (même entrepôt)                        |
| `manager@test.com`  | Manager                                              |
| `admin@test.com`    | Admin                                                |

## Lancer le front-end

Le front-end est pour l'instant le gabarit de départ de Vite : il ne communique pas encore avec l'API.

```bash title="frontend/"
pnpm install
pnpm dev
```

## Lancer plusieurs services à la fois

Le script `composer run dev` (dans `backend/`) démarre ensemble le serveur, le traitement de la file d'attente, la lecture des journaux (Pail) et Vite. La file d'attente ne sert pas encore : aucun traitement différé n'est codé.

:::note Sous Windows
Ce script n'a pas été essayé sous Windows. La lecture des journaux (Pail) peut y poser problème : en cas d'échec, lancez simplement `php artisan serve` dans un terminal, et `pnpm dev` dans un autre.
:::

## Si cela ne démarre pas

| Message                         | Cause probable                                                                     | Solution                                                          |
| ------------------------------- | ---------------------------------------------------------------------------------- | ----------------------------------------------------------------- |
| `could not find driver`         | L'extension `pdo_mysql` n'est pas activée dans le PHP utilisé en ligne de commande | L'activer dans le `php.ini` de ce PHP, puis relancer le terminal  |
| `Access denied for user`        | `DB_USERNAME` ou `DB_PASSWORD` incorrects                                          | Corriger `backend/.env`, puis `php artisan config:clear`          |
| `Unknown database`              | La base n'existe pas                                                               | La créer dans phpMyAdmin (voir plus haut)                         |
| Les tests modifient vos données | Ils pointent sur la mauvaise base                                                  | Vérifier `DB_DATABASE` dans `phpunit.xml` : `mini_store_erp_test` |

D'autres cas sont décrits dans [le dépannage](page:ref/troubleshooting).
