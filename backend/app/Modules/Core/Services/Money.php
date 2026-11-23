<?php

namespace App\Modules\Core\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Arrondi et calculs de montants (ADR-006) : le seul endroit où l'on arrondit.
 *
 * Arithmétique décimale exacte (`brick/math`), arrondi au plus proche avec 0,5 vers le haut,
 * au nombre de décimales de la devise. Les montants circulent en chaînes (jamais en float).
 */
final class Money
{
    /** Les colonnes de montants sont en DECIMAL(15,4). */
    private const MAX_DECIMALS = 4;

    /**
     * @param  int  $decimals  Décimales de la devise (0 pour XOF), de 0 à 4.
     *
     * @throws InvalidArgumentException Si $decimals est hors de 0..4.
     */
    public function __construct(private readonly int $decimals)
    {
        if ($decimals < 0 || $decimals > self::MAX_DECIMALS) {
            throw new InvalidArgumentException('Currency decimals must be between 0 and '.self::MAX_DECIMALS.'.');
        }
    }

    /**
     * Arrondit un montant aux décimales de la devise (0,5 vers le haut).
     *
     * @param  string|int  $amount  Nombre décimal (chaîne ou entier).
     * @return string Montant arrondi, toujours avec le nombre de décimales de la devise.
     */
    public function round(string|int $amount): string
    {
        return (string) BigDecimal::of($amount)->toScale($this->decimals, RoundingMode::HalfUp);
    }

    /**
     * HT net d'une ligne : arrondi(prix unitaire × quantité − remise de ligne).
     *
     * @param  string|int  $unitPrice  Prix unitaire HT.
     * @param  string|int  $quantity  Quantité (peut être décimale).
     * @param  string|int  $discount  Remise de la ligne, en montant.
     * @return string Net arrondi de la ligne.
     */
    public function lineNet(string|int $unitPrice, string|int $quantity, string|int $discount): string
    {
        return $this->round(
            BigDecimal::of($unitPrice)->multipliedBy($quantity)->minus($discount)
        );
    }

    /**
     * TVA d'un taux : calculée une seule fois sur la somme des bases nettes de ce taux, puis arrondie.
     * La division par 100 est faite par une multiplication par 0,01 (exacte, sans division).
     *
     * @param  string|int  $baseSum  Somme des bases nettes HT de ce taux.
     * @param  string|int  $rate  Taux en pourcentage (ex. 18).
     * @return string TVA arrondie.
     */
    public function taxForBase(string|int $baseSum, string|int $rate): string
    {
        return $this->round(
            BigDecimal::of($baseSum)->multipliedBy($rate)->multipliedBy('0.01')
        );
    }

    /**
     * Somme de montants (lignes arrondies, TVA…) : exacte, au format de la devise.
     *
     * @param  array<int, string|int>  $amounts  Montants à additionner (tableau vide → zéro).
     * @return string Somme.
     */
    public function sum(array $amounts): string
    {
        $total = BigDecimal::of(0);

        foreach ($amounts as $amount) {
            $total = $total->plus($amount);
        }

        return $this->round($total);
    }
}
