---
updated: 2026-12-04
verified: 2026-12-04
---
Cette page explique comment l'application donne un numéro à chaque facture, proforma, bon de livraison et bon de commande, et pourquoi ces numéros n'ont jamais de trou ni de doublon.

:::tip Statut
Le service de numérotation (`DocumentNumberingService`) est **codé et testé**. Les documents eux-mêmes (ventes, proformas, achats) viendront avec leurs modules : aujourd'hui, seul le service existe.
:::

## Le format d'un numéro

Un numéro a quatre parties, séparées par des tirets dans la base de données.

| Partie | Règle | Exemple |
|---|---|---|
| Préfixe | Lettres A–Z, 1 à 10 caractères. Réglé **par entrepôt** pour la vente, le proforma et le bon de livraison ; **par organisation** pour le bon de commande. | `FAC` |
| Année | Année civile, sur 2 ou 4 chiffres (choix de l'organisation). | `2026` ou `26` |
| Mois | Mois de la date du jour. | `11` |
| Compteur | De 4 à 8 chiffres (6 par défaut). Il repart à 1 chaque **année**, jamais chaque mois. | `000042` |

Exemple complet : `FAC-2026-11-000042`. L'utilisateur le voit **sans tirets** : `FAC202611000042`.

Les tirets restent dans la base pour retrouver chaque partie sans deviner la longueur du préfixe. La fonction `DocumentNumberingService::display()` est le seul endroit qui les retire : n'écrivez jamais un `str_replace` à la main.

:::note Pas d'incrémentation
Le compteur avance toujours de 1. Sur des factures, un trou dans la numérotation ressemble à une facture supprimée aux yeux d'un contrôleur.
:::

## Les séries

Chaque **série** a son propre compteur. Une série se définit par : l'organisation, le type de document, la portée et l'année civile. La portée est l'entrepôt pour la vente, le proforma et le bon de livraison, et l'organisation pour le bon de commande.

```text title="Exemple : cinq séries qui démarrent chacune à 1"
FAC-2026-11-000001   vente, entrepôt A
FAC-2026-11-000002   vente, entrepôt A (même série : le compteur avance)
BOU-2026-11-000001   vente, entrepôt B (autre entrepôt : autre série)
PRO-2026-11-000001   proforma, entrepôt A (autre type : autre série)
BC-2026-11-000001    bon de commande, toute l'organisation
```

Deux organisations différentes peuvent avoir les mêmes préfixes et les mêmes numéros : chacune a ses propres séries.

## Le format est figé dans la série

Au premier document de l'année, la série copie le préfixe, le format d'année et la largeur du compteur **tels qu'ils sont à cet instant**. Un changement de réglage ne modifie donc jamais les documents de l'année en cours.

:::timeline
- 15 novembre 2026 : première vente de l'entrepôt, numéro `FAC-2026-11-000001`.
- L'Admin change le préfixe en `XYZ`, l'année sur 2 chiffres et le compteur sur 8 chiffres.
- 20 novembre 2026 : vente suivante, numéro `FAC-2026-11-000002` (inchangé, la série est figée).
- 5 janvier 2027 : première vente de la nouvelle année, numéro `XYZ-27-01-00000001` (les nouveaux réglages s'appliquent).
:::

Conséquence : un préfixe ne change vraiment qu'en **début d'année**, tant qu'aucun document n'existe dans la nouvelle série.

## Un préfixe, un seul entrepôt

Un préfixe est refusé s'il est déjà utilisé, **pour le même type de document**, par un autre entrepôt de la même organisation. La méthode `prefixIsAvailable()` fait ce contrôle : elle regarde les séries existantes et les préfixes actuels des autres entrepôts.

- Le même entrepôt peut reprendre son propre préfixe.
- Un préfixe de facture peut être identique à un préfixe de proforma, car ce sont deux types différents.
- Si la série est créée avec un préfixe déjà pris, le service lève une `DomainException`.

## Aucun trou, aucun doublon

Le service prend le numéro en trois temps, **dans la transaction qui crée le document** :

:::steps
1. Il crée la série si elle n'existe pas. L'unicité de la série en base empêche deux requêtes simultanées de la créer deux fois.
2. Il verrouille la ligne de la série (`SELECT … FOR UPDATE`). Une autre vente de la même série attend la fin de cette transaction.
3. Il incrémente le compteur et formate le numéro avec les valeurs figées de la série.
:::

Si une étape échoue après la prise du numéro, la transaction est annulée : le compteur revient en arrière et aucun numéro n'est perdu.

```php title="Exemple d'usage (le module Ventes n'existe pas encore)"
DB::transaction(function () use ($organisation, $warehouse) {
    // ... mise à jour du stock, calculs ...

    // En dernière étape lente : le verrou ne dure que le temps des écritures restantes.
    $reference = app(DocumentNumberingService::class)
        ->next($organisation->id, 'sale', $warehouse->id);

    // ... création de la vente avec $reference ...
});
```

:::warning Toujours dans la transaction du document
Appelé en dehors de la transaction, le service ouvre la sienne : le numéro est alors attribué même si la création du document échoue ensuite. Cela crée un trou. Appelez-le toujours à l'intérieur de la transaction du document.
:::

Si le compteur dépasse sa largeur (par exemple 1 000 000 de ventes avec 6 chiffres), le numéro s'allonge d'un chiffre. Refuser une vente serait pire.

## Date et fuseau horaire

La date d'un document est toujours celle du jour, dans le **fuseau de l'organisation**, et elle n'est pas modifiable. L'année de la série et le mois du numéro suivent ce fuseau : le 31 décembre à 23 h 30 UTC est déjà le 1er janvier 2027 pour une organisation installée à Auckland, et son numéro est celui de 2027.

## Types et erreurs

| Type | Portée à fournir | Préfixe pris dans |
|---|---|---|
| `sale` | id de l'entrepôt | `warehouses.prefix_sale` |
| `proforma` | id de l'entrepôt | `warehouses.prefix_proforma` |
| `delivery_note` | id de l'entrepôt | `warehouses.prefix_delivery` |
| `purchase_order` | `0` (organisation) | `organisations.doc_prefix_purchase` |

Un type inconnu, une portée incohérente (par exemple un entrepôt pour un bon de commande) ou un entrepôt d'une autre organisation lèvent une `InvalidArgumentException`.

## Rechercher un numéro

Les utilisateurs taperont le numéro tel qu'ils le voient, sans tirets. La recherche par numéro sans tirets n'est **pas encore codée** : une colonne dérivée ou un retrait des tirets à la requête sera choisi au module Ventes.

## Vérifier

```bash title="backend/"
php artisan test --filter=DocumentNumberingServiceTest
```

Les tests couvrent le format, le compteur annuel, les séries indépendantes, le format figé, la réservation du préfixe, le fuseau horaire et l'absence de trou. Un test automatique ne peut pas faire attendre deux processus l'un sur l'autre : le blocage réel se vérifie à la main, avec deux terminaux `php artisan tinker` (le premier ouvre une transaction et prend un numéro sans valider ; le second doit attendre que le premier valide).
