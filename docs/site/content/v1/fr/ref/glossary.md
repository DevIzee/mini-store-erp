---
updated: 2026-12-04
verified: 2026-12-04
---
Le vocabulaire du projet. Le code et l'API utilisent des termes anglais ; l'interface les affiche en français. Passez la souris sur un terme souligné, dans les autres pages, pour voir sa définition.

## Organisation et accès

- **[[Organisation]]** : l'entreprise cliente (appelée « tenant » dans le code). Voir aussi [[multi-tenant]].
- **[[Entrepôt]]** : lieu de stock ou point de vente d'une organisation.
- **[[Rôle]]** : ensemble de permissions. Quatre rôles par défaut : Operator, Lead_Operator, Manager, Admin.
- **[[Permission]]** : droit atomique, nommé `ressource.action`.
- **[[SuperAdmin]]** : compte de la plateforme, hors des organisations.
- **[[Forfait]]** et **[[Abonnement]]** : l'offre du catalogue, et sa souscription par une organisation.

## Articles

- **[[Article]]** : produit ou service vendable.
- **[[Produit]]** : article physique géré en stock.
- **[[Service]]** : article immatériel, sans stock.

## Ventes et documents

- **[[Vente]]** : opération de caisse validée et définitive.
- **[[Proforma]]** : offre de prix, sans effet sur le stock.
- **[[Facture]]** : document imprimé d'une vente.
- **[[Série]]** : compteur de numérotation d'un type de document.
- **[[Exercice fiscal]]** : période de comptabilité qui verrouille les écritures.

## Stock

- **[[Réconciliation de stock]]** : correction du stock d'un entrepôt après un comptage physique.

## Décisions techniques

- **[[ADR]]** : fiche courte qui consigne une décision d'architecture.

## Vocabulaire du code et de l'interface

Utilisez toujours le terme du code dans le code, l'API et les identifiants.

| Dans le code | Dans l'interface | À éviter dans le code |
|---|---|---|
| `Item` | article | `Article`, `Product`, `SKU` |
| `Item_Group` | groupe d'articles | `Category`, `Family` |
| `Warehouse` | entrepôt | `Depot`, `Store`, `Location` |
| `Sale` | vente | `Order`, `Transaction` |
| `Proforma` | proforma | `Quote`, `Estimate` |
| `PurchaseOrder` | bon de commande | `SupplierOrder` |
| `Customer` | client | `Client`, `Buyer` |
| `StockReconciliation` | réconciliation de stock | `StockAdjustment`, `Inventory` |
| `StockEntry` | entrée, sortie ou transfert de stock | `StockMovement` |

Les libellés français de l'interface sont dans les fichiers `lang/fr`.
