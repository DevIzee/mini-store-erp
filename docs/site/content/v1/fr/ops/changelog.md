---
updated: 2026-12-04
---

Où en est le projet, ce qui a été fait, et ce qui reste à faire.

## Version actuelle

**0.1.0, en développement.** Aucune version n'a été publiée ni déployée. Le numéro de version sera utilisé à partir de la première mise en production.

## Ce qui a été fait

| Étape                            | Contenu                                                                                                                           |
| -------------------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| Conception                       | Domaine, schéma de la base, fiches de décisions (`docs/adr/`), identité du produit et système de design                           |
| Socle (module Core)              | Connexion, isolation entre organisations, rôles et permissions, taxes, forfaits, abonnements, paiements, données de démonstration |
| Tests du socle                   | Connexion, isolation entre organisations (une dizaine de tests au départ)                                                         |
| Format de l'API                  | Enveloppe unique de succès et d'erreur, codes d'erreur stables, messages en français et en anglais                                |
| Règles de calcul et de documents | Numérotation par série et par entrepôt, devise et arrondis (`Money`), exercice fiscal automatique                                 |
| Environnement                    | Base MySQL en développement et pour les tests (79 tests attendus)                                                                 |
| Documentation                    | Ce site (en français) et les fiches de décisions, dont l'ADR-006                                                                  |
| Sécurité                         | Limitation des tentatives de connexion (5 par minute, réglable), 82 tests                                                         |

## Ce qui reste à faire

Dans l'ordre prévu :

:::steps

1. **Dettes techniques** : configuration CORS, tests du reste de `Core`, messages de validation en français.
2. **Contrôleurs du module Core** : organisation (avec logos), entrepôts, utilisateurs, rôles, exercices, taxes.
3. **Module Plateforme (SuperAdmin)** : forfaits, attribution, paiements, organisations, registre des modèles d'impression.
4. **Module Catalogue**, puis **Tiers**, **Ventes**, **Achats**, **Stock**, **Analytics**, **ImportExport**.
5. **Interface Vue** : à partir des modules prêts.
6. **Mise en production** : voir [Déploiement](page:ops/deploy).
   :::

## Prévu pour la version 2

- Changement de forfait par l'Admin, avec paiement en ligne.
- Blocage réel par les limites et les formats d'impression du forfait.
- Désactivation d'un rôle par défaut, création de rôles personnalisés.
- Notifications par e-mail et par SMS.
- File d'attente sur Redis.
- Plusieurs devises, s'il devient nécessaire (la base est prête à accueillir une devise par organisation).

## Tenir cette page à jour

À la fin de chaque séance, ajoutez une ligne à « Ce qui a été fait » et ajustez « Ce qui reste à faire ». Le détail technique reste dans `docs/handoff.md`.
