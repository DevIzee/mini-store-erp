<?php

namespace Tests\Unit\Modules\Core;

use App\Modules\Core\Services\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    /**
     * Arrondi au plus proche, 0,5 vers le haut (HALF_UP). 2,5 → 3 prouve que ce n'est pas
     * l'arrondi « au pair » (qui donnerait 2).
     */
    public function test_arrondi_half_up_sans_decimale(): void
    {
        $money = new Money(0);

        $this->assertSame('3', $money->round('2.5'));
        $this->assertSame('2', $money->round('2.4'));
        $this->assertSame('1', $money->round('0.5'));
        $this->assertSame('2', $money->round('1.5'));
        $this->assertSame('1235', $money->round('1234.5000'));
        $this->assertSame('1500', $money->round(1500));
    }

    /**
     * Arithmétique décimale exacte : 1,005 donne 1,01 (un float donnerait 1,00).
     * Le résultat garde toujours le nombre de décimales de la devise.
     */
    public function test_arrondi_avec_decimales_est_exact(): void
    {
        $money = new Money(2);

        $this->assertSame('1.01', $money->round('1.005'));
        $this->assertSame('10.00', $money->round('10'));
    }

    /**
     * Ligne : net = arrondi(prix × quantité − remise).
     */
    public function test_net_de_ligne(): void
    {
        $money = new Money(0);

        $this->assertSame('3000', $money->lineNet('1500', '2', '0'));
        $this->assertSame('1250', $money->lineNet('1000', '1.5', '250'));
        $this->assertSame('250', $money->lineNet('100', '3', '50'));
        $this->assertSame('250', $money->lineNet('1000', '0.25', '0'));
        $this->assertSame('1000', $money->lineNet('333.33', '3', '0')); // 999,99 arrondi
    }

    /**
     * TVA calculée une seule fois par taux, sur la somme des bases, puis arrondie.
     */
    public function test_tva_par_taux(): void
    {
        $money = new Money(0);

        $this->assertSame('1800', $money->taxForBase('10000', '18'));
        $this->assertSame('181', $money->taxForBase('1005', '18')); // 180,9
        $this->assertSame('0', $money->taxForBase('1000', '0'));
    }

    /**
     * Règle 2 : la TVA se calcule sur la SOMME des bases. Trois lignes de 1 à 18 % donnent
     * 0 TVA si chaque ligne était arrondie seule (0,18 → 0), mais 1 sur la somme (0,54 → 1).
     */
    public function test_tva_sur_la_somme_des_bases_et_non_par_ligne(): void
    {
        $money = new Money(0);

        $sumOfBases = $money->sum(['1', '1', '1']);

        $this->assertSame('3', $sumOfBases);
        $this->assertSame('1', $money->taxForBase($sumOfBases, '18'));
        $this->assertSame('0', $money->taxForBase('1', '18'));
    }

    /**
     * Totaux : HT = somme des lignes arrondies ; TTC = HT + TVA. Tout s'additionne exactement.
     */
    public function test_somme_et_ttc(): void
    {
        $money = new Money(0);

        $ht = $money->sum(['1000', '2500', '333']);
        $tva = $money->taxForBase($ht, '18'); // 3833 × 0,18 = 689,94 → 690

        $this->assertSame('3833', $ht);
        $this->assertSame('690', $tva);
        $this->assertSame('4523', $money->sum([$ht, $tva]));

        $this->assertSame('10.30', (new Money(2))->sum(['10.10', '0.20']));
        $this->assertSame('0', $money->sum([]));
    }

    /**
     * Nombre de décimales hors de 0..4 : refusé (les colonnes sont en DECIMAL(15,4)).
     */
    public function test_decimales_hors_limites_sont_refusees(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Money(5);
    }

    public function test_decimales_negatives_sont_refusees(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Money(-1);
    }
}
