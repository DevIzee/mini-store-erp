---
updated: 2026-12-04
verified: 2026-12-04
---
Cette page présente le projet en deux minutes : à quoi il sert, pour qui, et ce qu'il couvre dans sa première version.

## Vision

**mini-store-erp** est un micro-ERP en ligne pour les petites entreprises d'Afrique de l'Ouest (boutiques, supérettes, grossistes, pharmacies, quincailleries), en commençant par le Togo. Il fait l'essentiel : vendre vite, suivre le stock, savoir ce qu'on a gagné dans la journée, imprimer une facture. Il le fait sans la lourdeur des ERP classiques, conçus pour des équipes informatiques, une connexion stable et de gros budgets.

Chaque fonction qui n'est pas dans ce périmètre est un refus volontaire : le produit reste simple.

## Utilisateurs

L'interface s'adapte aux **permissions** de l'utilisateur, jamais à son titre : un bouton apparaît parce que l'utilisateur a le droit correspondant.

| Profil | Ce qu'il fait avec l'application |
|---|---|
| Operator (caissier) | Crée une vente en moins de 30 secondes, scanne un code-barres, imprime le ticket 80 mm, crée un proforma |
| Lead_Operator (responsable de dépôt) | Enregistre les réceptions et sorties de stock, suit les alertes de stock bas de son entrepôt, convertit un proforma en vente |
| Manager | Voit les ventes et les stocks de tous les entrepôts, crée les bons de commande fournisseur, valide les réconciliations d'inventaire, gère les comptes des deux rôles précédents |
| Admin (propriétaire) | Paramètre l'organisation (en-têtes, taxes, numérotation), gère les entrepôts et les utilisateurs de rang inférieur, accède à tous les rapports, consulte l'abonnement |
| SuperAdmin (équipe de la plateforme) | Hors des organisations : crée les forfaits, attribue les abonnements, gère les organisations et leurs Admins |

Un Operator et un Lead_Operator sont rattachés à **un seul entrepôt** et ne voient que ses données. Le SuperAdmin n'apparaît jamais dans l'interface d'une organisation.

## Contraintes du terrain

Ces contraintes ne se négocient pas :

- **Mobile d'abord** : les écrans de vente et de stock doivent fonctionner sur 360 px de large.
- **Connexion intermittente** : une action critique ne doit jamais échouer sans prévenir.
- **Écrans d'entrée de gamme** : contraste élevé, pas d'effets lourds.
- **Impression** : ticket thermique 80 mm et facture A4, tous deux par l'impression du navigateur.
- **Interface 100 % en français** (le code et l'API utilisent les termes anglais du glossaire).

## Périmètre de la première version

:::tip Dans le périmètre
- Ventes avec ticket thermique 80 mm, remises par ligne et prix de vente minimum contrôlé
- Proformas et conversion en vente
- Factures A4, bons de livraison, bons de commande fournisseur
- Articles (produits et services), groupes, unités, taxes
- Clients et fournisseurs
- Stock : entrées, sorties, transferts entre entrepôts, réconciliation d'inventaire, alertes de stock bas
- Plusieurs entrepôts par organisation
- Import et export CSV (articles, clients, fournisseurs)
- Neuf rapports (ventes par période, nombre de ventes, ventes par article, produits les plus vendus, marge brute, valeur du stock, ventes par caissier, meilleurs clients, ventes par service)
- Utilisateurs, rôles et permissions ; exercices fiscaux ; numérotation automatique des documents
:::

:::note Hors périmètre
Comptabilité en partie double (journaux, bilans), paie et ressources humaines, CRM avancé, vente en ligne, mode hors ligne avec synchronisation, application mobile native, plusieurs devises dans une même organisation, paiement mobile money automatisé, facturation électronique normalisée, gestion de production. Ces exclusions gardent le produit petit ; ne préparez pas d'extension vers elles.
:::

## Où en est le projet

Le projet est en développement ; rien n'est déployé. Le **socle (module Core)** est codé et testé : connexion, isolation des données entre organisations ([[multi-tenant]]), rôles et permissions, taxes, forfaits et abonnements, devise, numérotation des documents, exercices fiscaux. Les modules métier (catalogue, ventes, achats, stock, rapports) sont conçus mais pas encore codés. L'interface Vue 3 est encore le gabarit de départ.

Pour un premier tour du code, continuez avec [la structure du dépôt](page:architecture/repo-structure). Pour comprendre les règles de calcul, lisez le groupe « Règles métier » de ce site.
