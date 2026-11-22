# mini-store-erp — Backend

API REST Laravel 13 alimentant le micro-ERP SaaS pour les petites entreprises d'Afrique de l'Ouest.

## Rôle de ce service

Ce backend expose l'ensemble des endpoints métier : gestion des articles, du stock, de la facturation, des tiers (clients/fournisseurs), des utilisateurs et des permissions. Il fournit les données des documents imprimables (tickets thermiques, factures A4) ; l'impression se fait dans le navigateur.

## Stack

- **Framework** : Laravel 13 (PHP ≥ 8.3)
- **Base de données** : MySQL (développement et production)
- **Queue** : Database (dev) — Redis (prod recommandé)
- **Cache** : Database
- **Sessions** : Database
- **Tests** : PHPUnit 12

## Installation

Prérequis : MySQL, avec deux bases vides (`mini_store_erp` pour le développement, `mini_store_erp_test` pour les tests, que la commande de test vide à chaque lancement), et les variables `DB_*` renseignées dans `backend/.env`.
Installe les dépendances, génère la clé d'app, exécute les migrations et compile les assets.

```bash
php artisan migrate:fresh --seed
composer run setup
```

## Démarrage

```bash
composer run dev
```

## Formatage

```bash
vendor/bin/pint
vendor/bin/phpcs
```

Lance en parallèle : serveur HTTP, queue worker, log viewer (Pail) et Vite.

## Tests

```bash
composer run test

#Les tests utilisent la base `mini_store_erp_test` (définie dans `phpunit.xml`).
```

## Structure notable

```
backend/
├── app/
│   ├── Modules/            # Un dossier par module (Core, …) : Http, Models, Resources, Services…
│   └── Providers/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── routes/
│   ├── api.php
│   ├── web.php
│   └── console.php
└── config/
```

## Conformité comptable

Le moteur de facturation prend en charge les systèmes comptables en vigueur en Afrique de l'Ouest (SYSCOHADA), avec paramétrage de l'année comptable et des règles de calcul par zone géographique.
