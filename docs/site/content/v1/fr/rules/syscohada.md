---
updated: 2026-12-04
---
Le projet vise les petites entreprises de la zone UEMOA, où la comptabilité suit le référentiel SYSCOHADA. Cette page dit **honnêtement** ce que le logiciel garantit déjà, ce qu'un comptable doit encore valider, et ce qui n'existe pas.

:::warning Ce n'est pas une certification
Le projet ne contient aucune règle comptable spécifique à SYSCOHADA, et aucun comptable n'a encore validé la numérotation ni le calcul de la TVA. N'affirmez jamais à un client que le logiciel « est conforme SYSCOHADA » : les points ci-dessous sont des **garanties techniques**, pas une validation.
:::

## Ce que le logiciel garantit déjà

| Garantie | Comment | État |
|---|---|---|
| Numéros de facture continus, sans trou ni doublon | Compteur verrouillé dans la transaction du document ([détail](page:rules/numbering)) | Codé et testé |
| Pas d'antidatage | La date d'un document est toujours celle du jour | Décidé, appliqué avec le module Ventes |
| Une facture ne peut être ni modifiée ni supprimée | Une vente est définitive, sans suppression possible ([détail](page:rules/proforma-vs-sale)) | Décidé, appliqué avec le module Ventes |
| Le taux de TVA d'une facture ne change plus | Le taux et le nom de la taxe sont copiés sur chaque ligne | Décidé, appliqué avec le module Ventes |
| Une facture réimprimée reste identique | L'identité du vendeur, du client et la désignation des articles sont copiées à l'émission | Décidé, appliqué avec le module Ventes |
| Montants en franc CFA sans décimale, arrondis cohérents | Service `Money` ([détail](page:rules/currency-rounding)) | Codé et testé |
| Une période close ne se modifie plus | Exercice fiscal qui verrouille les écritures ([détail](page:rules/fiscal-year)) | Codé et testé |

## Ce qu'un comptable doit valider

Trois choix techniques n'ont pas encore été confrontés à la règle fiscale du pays de l'entreprise.

:::steps
1. **TVA arrondie par taux.** La TVA est calculée une seule fois par taux, sur la somme des bases, puis arrondie. La somme des TVA de chaque ligne peut différer de quelques francs : l'administration fiscale doit accepter ce calcul.
2. **Une série de numéros par entrepôt.** Chaque entrepôt a son propre préfixe et son propre compteur, au lieu d'une série unique pour toute l'entreprise.
3. **Continuité de la série des ventes.** Chaque série est continue, mais le préfixe peut changer en début d'année, et les séries sont par entrepôt.
:::

À faire valider **avant la mise en production**, avec le comptable ou l'administration fiscale du pays.

## Ce qui n'existe pas

Ces fonctions sont **hors du périmètre** de la version 1 :

- le plan comptable, les journaux et les écritures en partie double ;
- les bilans et comptes de résultat ;
- la facturation électronique normalisée (OTR au Togo) ;
- la paie et les ressources humaines.

Le logiciel produit des documents de vente propres et traçables ; il ne remplace pas la comptabilité de l'entreprise.
