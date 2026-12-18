---
updated: 2026-12-04
verified: 2026-12-04
---
Cette page explique dans quelle devise l'application calcule, et comment elle arrondit chaque montant. Tous les calculs de montants passent par un seul service, `Money`, pour qu'aucune règle d'arrondi ne soit écrite ailleurs.

:::tip Statut
Le service `Money` et la table des devises sont **codés et testés**. Le calcul des documents complets (ventes, proformas) viendra avec le module Ventes.
:::

## La devise

L'application travaille en **XOF** (franc CFA, zone UEMOA), sans décimale. Une organisation a **une seule devise**, jamais plusieurs mélangées. La table `currencies` prépare l'avenir : ajouter une devise pour toute une organisation consiste à ajouter une ligne dans cette table, sans toucher au code des ventes.

| Colonne | Rôle | Valeur pour XOF |
|---|---|---|
| `code` | Code de la devise, clé de la table | `XOF` |
| `name` | Nom affiché | `Franc CFA (UEMOA)` |
| `symbol` | Symbole | `F CFA` |
| `decimals` | Décimales d'arrondi et d'affichage | `0` |
| `is_active` | Devise utilisable ou non | oui |

- La ligne `XOF` est insérée par la **migration** elle-même, pas par un seeder : les tests ne lancent pas les seeders et ont pourtant besoin de cette donnée.
- `organisations.currency_code` est une clé étrangère vers `currencies` : la base refuse une devise inconnue.
- Les montants sont stockés en `DECIMAL(15,4)`, quelle que soit la devise.

:::note Décidé, pas encore codé
La devise d'une organisation ne sera plus modifiable dès qu'un document existe, et chaque document gardera une copie de son `currency_code`. Cela viendra avec les contrôleurs de l'organisation et le module Ventes.
:::

## Les règles de calcul

Les montants circulent sous forme de **chaînes de caractères**, jamais de nombres à virgule flottante (`float`) : un `float` donnerait 1,00 pour 1,005, alors que `Money` donne 1,01.

| Étape | Règle |
|---|---|
| Ligne | `net = arrondi(prix HT × quantité − remise de ligne)` |
| TVA | Calculée **une seule fois par taux**, sur la **somme des bases nettes** de ce taux, puis arrondie |
| Total HT | Somme des lignes arrondies |
| Total TTC | Total HT + total de TVA |

L'arrondi se fait **au plus proche, avec 0,5 vers le haut** : 2,5 devient 3 (et non 2, comme le ferait un arrondi « au pair »). L'arithmétique est décimale exacte, avec la bibliothèque `brick/math`.

### Pourquoi calculer la TVA sur la somme et non ligne par ligne

Trois lignes de 1 F à 18 % : arrondie ligne par ligne, chaque TVA vaut 0,18 donc 0 F, soit **0 F au total**. Calculée sur la somme (3 F × 18 % = 0,54), elle vaut **1 F**. La règle de la somme évite ce genre d'écart et garantit que tout ce qui est affiché s'additionne exactement.

## Utiliser `Money`

```php title="Exemple"
$money = $organisation->currency->money();     // réglé sur les décimales de la devise

$net = $money->lineNet('1000', '1.5', '250');  // "1250" : 1000 × 1,5 − 250
$tva = $money->taxForBase('3833', '18');       // "690"  : 3833 × 18 % = 689,94
$ttc = $money->sum(['3833', $tva]);            // "4523" : HT + TVA
```

- `round($montant)` arrondit un montant aux décimales de la devise.
- `lineNet($prix, $quantité, $remise)` calcule le net d'une ligne.
- `taxForBase($sommeDesBases, $taux)` calcule la TVA d'un taux.
- `sum([...])` additionne exactement.
- Le constructeur refuse un nombre de décimales hors de 0 à 4 (les colonnes sont en `DECIMAL(15,4)`) avec une `InvalidArgumentException`.

:::warning N'arrondissez jamais ailleurs
Pas de `round()` ni de `number_format()` pour un montant : passez toujours par `Money`. Une décimale écrite en dur casserait l'ajout d'une autre devise.
:::

## Pas encore codé

Le formatage pour l'affichage (« 1 234 F CFA », séparateurs) n'existe pas encore : il lira les données de `currencies` et sera ajouté au besoin du module Ventes ou de l'interface.

## Vérifier

```bash title="backend/"
php artisan test --filter=MoneyTest
php artisan test --filter=CurrencyTest
```
