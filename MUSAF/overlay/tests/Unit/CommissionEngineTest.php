<?php
namespace Tests\Unit;

use App\Services\CommissionEngine;
use PHPUnit\Framework\TestCase;

class CommissionEngineTest extends TestCase
{
    public function test_exemple_du_cadrage(): void
    {
        $e = new CommissionEngine(0.20, 0.50, 3.0);
        $t = $e->termsFor(100);
        $this->assertSame(120.0, $t['price']);
        $this->assertSame(10.0, $t['affiliate_commission']);
        $s = CommissionEngine::split(100, 10, 3, 1, 120, true);
        $this->assertSame(['supplier' => 100.0, 'affiliate' => 10.0, 'logistics' => 3.0, 'musaf' => 7.0], $s);
    }

    public function test_sans_affilie_la_part_revient_a_musaf(): void
    {
        $s = CommissionEngine::split(100, 10, 3, 1, 120, false);
        $this->assertSame(0.0, $s['affiliate']);
        $this->assertSame(17.0, $s['musaf']);
    }

    public function test_la_somme_des_parts_fait_toujours_le_total(): void
    {
        $s = CommissionEngine::split(16, 3, 1.5, 4, 88, true);
        $this->assertEqualsWithDelta(88, array_sum($s), 0.001);
    }
}
