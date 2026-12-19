<?php
namespace App\Services;

/**
 * Moteur de commission, volontairement sans dépendance Laravel (testable seul).
 * Exemple du cadrage : base 100 $, majoration 20 %, part affilié 50 %, logistique 3 $
 *   => prix client 120 $, affilié 10 $, logistique 3 $, MUSAF 7 $.
 */
final class CommissionEngine
{
    public function __construct(
        public readonly float $markup,
        public readonly float $affiliateShare,
        public readonly float $logisticsFee,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            (float) config('musaf.markup'),
            (float) config('musaf.affiliate_share'),
            (float) config('musaf.logistics_fee'),
        );
    }

    /** Prix client en dollars entiers (arrondi au supérieur). */
    public function priceFor(float $base): float
    {
        return (float) ceil(round($base * (1 + $this->markup), 2));
    }

    /** @return array{base_price: float, price: float, affiliate_commission: float, logistics_fee: float} */
    public function termsFor(float $base): array
    {
        $price = $this->priceFor($base);
        $margin = $price - $base;
        return [
            'base_price' => $base,
            'price' => $price,
            'affiliate_commission' => round($margin * $this->affiliateShare, 2),
            'logistics_fee' => $this->logisticsFee,
        ];
    }

    /**
     * Répartition d'une commande (montants totaux, pas unitaires).
     * Sans affilié (accès direct, lien invalide, auto-achat), la part affilié revient à MUSAF.
     *
     * @return array{supplier: float, affiliate: float, logistics: float, musaf: float}
     */
    public static function split(float $unitBase, float $unitCommission, float $logisticsFee, int $qty, float $total, bool $hasAffiliate): array
    {
        $supplier = round($unitBase * $qty, 2);
        $affiliate = $hasAffiliate ? round($unitCommission * $qty, 2) : 0.0;
        $logistics = round($logisticsFee, 2);
        return [
            'supplier' => $supplier,
            'affiliate' => $affiliate,
            'logistics' => $logistics,
            'musaf' => round($total - $supplier - $affiliate - $logistics, 2),
        ];
    }
}
