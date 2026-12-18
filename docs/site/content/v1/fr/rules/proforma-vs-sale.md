---
updated: 2026-12-04
---
Un proforma et une vente se ressemblent à l'écran et à l'impression, mais ce ne sont pas le même objet dans le code. Cette page explique la différence, la raison de ce choix, et ce qui se passe quand un proforma devient une vente.

:::note Statut : décidé, pas encore codé
Ces règles sont décidées (ADR-006) et décrites dans le schéma de base de données. Les tables et les actions arriveront avec le module Ventes.
:::

## En deux phrases

Un **proforma** est une offre de prix envoyée au client avant son achat : il ne touche ni au stock ni aux comptes. Une **vente** est l'opération de caisse validée : elle retire du stock et ne peut plus jamais être modifiée ni supprimée. Une vente peut naître d'un proforma.

## Comparaison

| | Proforma | Vente (facture) |
|---|---|---|
| Rôle | Offre de prix, pour accord du client | Opération validée, définitive |
| Effet sur le stock | Aucun | Le stock est décrémenté à la création |
| Modification | Possible tant qu'il n'est pas converti | Impossible |
| Suppression | Possible tant qu'il n'est pas converti (suppression définitive, tracée) | Jamais |
| Numéro | Série du proforma de l'entrepôt (ex. `PRO-2026-11-000001`) | Série de vente de l'entrepôt (ex. `FAC-2026-11-000001`) |
| Date | Date du jour | Date du jour |
| Tables | `proformas`, `proforma_lines`, `proforma_tax_totals` | `sales`, `sale_lines`, `sale_tax_totals` |
| Impression | Même modèle de page que la facture (A4 uniquement) | Ticket 80 mm, A4 ou double |

## Pourquoi deux tables ?

On aurait pu mettre les deux dans une seule table avec une colonne « statut ». Nous ne l'avons pas fait :

- Une vente n'a **jamais d'état brouillon** : elle est validée dès sa création, et elle n'a pas de colonne de suppression. Avec une table séparée, aucun chemin du code ne peut la supprimer.
- Une table unique obligerait à protéger chaque règle (suppression, stock, numérotation) par une condition sur le statut. Un oubli dans une seule condition casserait une garantie.
- Le proforma et la vente ont des numérotations différentes (séries `PRO` et `FAC`) et des effets différents sur le stock.

## Où est la facture ?

La facture **n'a pas de table**. C'est le document imprimé d'une vente, et son numéro est celui de la vente (`sales.reference`). Une table `invoices` n'aurait contenu qu'une référence et une date, déjà portées par la vente : elle a été supprimée du schéma.

## La conversion pas à pas

```mermaid
flowchart LR
  P["Proforma (série PRO)"] -->|conversion| V["Vente (série FAC)"]
  V --> I["Impression de la facture"]
  P -->|"suppression, tant que non converti"| X["Supprimé et tracé"]
```

:::steps
1. L'application vérifie que le proforma n'est pas déjà converti et que l'utilisateur a accès à son entrepôt.
2. Dans une seule transaction, elle crée la vente avec les lignes du proforma. Les contrôles habituels s'appliquent : prix minimum, remise maximale et stock disponible.
3. La vente reçoit un numéro de la série de vente de l'entrepôt du proforma et la **date du jour**, et le stock est décrémenté.
4. Le proforma garde le lien vers la vente créée (`converted_sale_id`).
:::

Un proforma converti ne peut ni être converti une seconde fois, ni être supprimé.

:::warning Point encore ouvert
À la conversion, faut-il garder les prix du proforma ou reprendre les prix actuels de l'article ? La décision sera prise au module Ventes. Dans les deux cas, les contrôles de prix minimum et de stock sont refaits au moment de la conversion.
:::

## Suppression et exercice fiscal

Un proforma non converti reste supprimable même si son exercice est clos : il n'a aucun effet sur le stock ni sur les comptes. Une vente n'est jamais supprimable. La création d'un proforma, elle, passe par le contrôle de l'[exercice fiscal](page:rules/fiscal-year), comme tout document.
