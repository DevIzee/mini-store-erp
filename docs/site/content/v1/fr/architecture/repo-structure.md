---
updated: 2026-12-04
verified: 2026-12-04
---
Où se trouve chaque chose dans le dépôt, et les conventions de rangement.

## L'arborescence

```tree
mini-store-erp/
  backend/ # API Laravel 13
    app/
      Http/Controllers/ # classe de base des contrôleurs
      Modules/ # un dossier par module métier
        Core/ # le seul module codé : socle du projet
          Http/
            Controllers/ # AuthController
            Middleware/ # SetTenantContext, CheckFiscalYear, SetLocale
            Requests/ # validation des entrées (LoginRequest)
            Responses/ # ApiResponse : enveloppes de succès et d'erreur
          Models/ # Organisation, User, Role, Warehouse, Tax…
          Resources/ # mise en forme des réponses (UserResource)
          Services/ # DocumentNumberingService, Money
          Traits/ # BelongsToTenant
          routes.php # routes du module
      Providers/
    bootstrap/app.php # middleware, gestion des erreurs, routes
    config/ # auth, sanctum, app (langues supportées)…
    database/
      factories/ # fabriques de données pour les tests
      migrations/ # structure de la base
      seeders/ # données de démonstration
    lang/
      en/ # messages en anglais (auth, errors, permissions)
      fr/ # messages en français
    routes/ # api.php (toutes les routes de l'API), web.php, console.php
    tests/
      Feature/Modules/Core/ # tests d'API du module Core
      Unit/Modules/Core/ # tests unitaires (Money)
      TestCase.php # classe de base des tests
    .env.example # variables à renseigner
    phpunit.xml # configuration des tests (base de test)
  frontend/ # interface Vue 3 et Vite
    src/ # gabarit de départ : App.vue, main.js, components/
  docs/
    adr/ # fiches de décisions techniques
    context.md # glossaire et règles métier
    system-design.md # schéma de la base et flux
    handoff.md # état du projet et suite
    agent_instructions.md # méthode de travail
    site/ # cette documentation
  PRODUCT.md # identité du produit
  DESIGN.md # système de design
```

Les modules Catalogue, Tiers, Ventes, Achats, Stock, Analytics et ImportExport n'existent pas encore dans `app/Modules/` : ils seront créés sur le même modèle que `Core`.

## Conventions

- **Un module = un dossier** `app/Modules/{Module}/`, avec les mêmes sous-dossiers que `Core` : `Actions`, `Http/Controllers`, `Http/Middleware`, `Http/Requests`, `Models`, `Observers`, `Resources`, `Services`, `Traits`. Ne créez que les dossiers utiles.
- **Routes** : chaque module a son fichier `routes.php`, inclus depuis `backend/routes/api.php` dans le groupe protégé. Toutes les routes sont sous `/api/v1/`.
- **Migrations** : elles restent dans `database/migrations/`, où les outils de Laravel les attendent. Les migrations de base sont numérotées `0001_01_01_0000NN` ; l'ordre compte (une clé étrangère doit viser une table déjà créée).
- **Modèles** : un modèle d'un module déclare sa fabrique de test avec `newFactory()`, parce que les modèles ne sont pas dans le dossier par défaut de Laravel.
- **Tests** : ils reproduisent l'arborescence du code. Un test d'API du module `Ventes` ira dans `tests/Feature/Modules/Ventes/`, un test unitaire dans `tests/Unit/Modules/Ventes/`.
- **Messages affichés à l'utilisateur** : aucun texte en dur. Ils vont dans `lang/en/` et `lang/fr/`.
- **Secrets** : jamais dans le dépôt. Les variables vont dans `backend/.env` (non versionné), dont le modèle est `.env.example`.
- **Commandes Artisan** : `make:model` et `make:controller` créent dans les dossiers par défaut de Laravel. Déplacez ensuite le fichier dans le module, ou donnez le chemin voulu.
