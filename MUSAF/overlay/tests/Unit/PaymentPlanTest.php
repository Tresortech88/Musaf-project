<?php
namespace Tests\Unit;

use App\Services\PaymentPlan;
use PHPUnit\Framework\TestCase;

class PaymentPlanTest extends TestCase
{
    public function test_exemple_du_cadrage_sans_arrondi(): void
    {
        $this->assertSame([26.25, 78.75], PaymentPlan::split(105, 0.25, false));
    }

    public function test_montants_entiers_le_solde_absorbe_l_arrondi(): void
    {
        $this->assertSame([7.0, 21.0], PaymentPlan::split(28, 0.25, true));
        [$d, $b] = PaymentPlan::split(22, 0.25, true);
        $this->assertSame([6.0, 16.0], [$d, $b]);
        $this->assertEqualsWithDelta(22, $d + $b, 0.001);
    }
}
