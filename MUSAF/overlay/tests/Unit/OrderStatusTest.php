<?php
namespace Tests\Unit;

use App\Enums\OrderStatus as S;
use App\Enums\Role;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_parcours_nominal(): void
    {
        $this->assertTrue(S::PendingPayment->canGoTo(S::Confirmed));
        $this->assertTrue(S::Delivered->canGoTo(S::BalancePaid));
        $this->assertFalse(S::PendingPayment->canGoTo(S::Delivered));
        $this->assertFalse(S::Cancelled->canGoTo(S::Confirmed));
    }

    public function test_droits_par_role(): void
    {
        $this->assertTrue(S::ReadyForPickup->allowedFor(Role::Merchant));
        $this->assertFalse(S::ReadyForPickup->allowedFor(Role::Courier));
        $this->assertTrue(S::Delivered->allowedFor(Role::Courier));
        $this->assertFalse(S::Delivered->allowedFor(Role::Affiliate));
        $this->assertTrue(S::Delivered->allowedFor(Role::Admin));
    }
}
