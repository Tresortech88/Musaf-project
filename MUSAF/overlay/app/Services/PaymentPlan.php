<?php
namespace App\Services;

/** Règle 25 % / 75 %. Le solde absorbe l'arrondi, la somme des deux fait toujours le total. */
final class PaymentPlan
{
    /** @return array{0: float, 1: float} [acompte, solde] */
    public static function split(float $total, float $rate = 0.25, bool $integerAmounts = true): array
    {
        $deposit = $integerAmounts ? (float) ceil(round($total * $rate, 2)) : round($total * $rate, 2);
        $deposit = min($deposit, $total);
        return [$deposit, round($total - $deposit, 2)];
    }
}
