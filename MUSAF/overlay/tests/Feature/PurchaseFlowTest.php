<?php
namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\AffiliateLink;
use App\Models\AffiliateProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PurchaseFlowTest extends TestCase
{
    use RefreshDatabase;

    private function world(): array
    {
        config(['cinetpay.api_key' => 'k', 'cinetpay.site_id' => 's', 'cinetpay.public_url' => 'https://demo.test']);
        $merchant = User::factory()->create(['role' => Role::Merchant]);
        $aff = User::factory()->create(['role' => Role::Affiliate, 'phone' => '891234567']);
        AffiliateProfile::create(['user_id' => $aff->id, 'code' => 'AFF1', 'status' => 'approved']);
        $product = Product::create(['merchant_id' => $merchant->id, 'name' => 'Sac', 'slug' => 'sac', 'base_price' => 16, 'price' => 22,
            'affiliate_commission' => 3, 'logistics_fee' => 1.5, 'stock' => 5, 'status' => 'active']);
        return [$merchant, $aff, $product, AffiliateLink::forAffiliate($aff, $product)];
    }

    private function fakeCinetPay(string $amount): void
    {
        Http::fake([
            '*/payment/check' => Http::response(['code' => '00', 'data' => ['status' => 'ACCEPTED', 'amount' => $amount, 'currency' => 'USD', 'payment_method' => 'OM']]),
            '*/payment' => Http::response(['code' => '201', 'data' => ['payment_token' => 't', 'payment_url' => 'https://checkout.cinetpay.test/pay']]),
        ]);
    }

    private function buy(Product $p, string $phone = '974561230'): Order
    {
        $this->post("/p/{$p->slug}/commander", ['name' => 'Grace Mwamba', 'phone' => $phone, 'commune' => 'Kampemba', 'address' => 'Av Kasenga 12', 'quantity' => 1])
            ->assertRedirect('https://checkout.cinetpay.test/pay');
        return Order::firstOrFail();
    }

    public function test_acompte_confirme_la_commande_et_reserve_le_stock(): void
    {
        [, , $p] = $this->world();
        $this->fakeCinetPay('6');
        $order = $this->buy($p);
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(4, $p->fresh()->stock);

        $tx = $order->payments()->firstOrFail()->provider_tx;
        $this->post('/cinetpay/notify', ['cpm_trans_id' => $tx])->assertOk();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->post('/cinetpay/notify', ['cpm_trans_id' => $tx])->assertOk(); // idempotent
        $this->assertSame(1, $order->histories()->where('to_status', 'CONFIRMED')->count());
    }

    public function test_montant_different_est_refuse(): void
    {
        [, , $p] = $this->world();
        $this->fakeCinetPay('1');
        $order = $this->buy($p);
        $this->post('/cinetpay/notify', ['cpm_trans_id' => $order->payments()->firstOrFail()->provider_tx])->assertOk();
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame('review', $order->payments()->firstOrFail()->status);
    }

    public function test_attribution_dernier_lien_et_auto_achat(): void
    {
        [, $aff, $p, $link] = $this->world();
        $this->fakeCinetPay('6');
        $this->get("/p/{$p->slug}?ref={$link->code}");
        $this->assertSame($aff->id, $this->buy($p)->affiliate_id);
        Order::query()->delete();

        $this->get("/p/{$p->slug}?ref={$link->code}");
        $this->assertNull($this->buy($p, '0891234567')->affiliate_id); // règle 3 : auto-achat
    }

    public function test_boucle_complete_commission_apres_24h(): void
    {
        [$merchant, $aff, $p, $link] = $this->world();
        $this->fakeCinetPay('6');
        $this->get("/p/{$p->slug}?ref={$link->code}");
        $order = $this->buy($p);
        $this->post('/cinetpay/notify', ['cpm_trans_id' => $order->payments()->firstOrFail()->provider_tx]);

        $wf = app(OrderWorkflow::class);
        $courier = User::factory()->create(['role' => Role::Courier]);
        $wf->transition($order, OrderStatus::Preparing, $merchant);
        $wf->transition($order, OrderStatus::ReadyForPickup, $merchant);
        $wf->transition($order, OrderStatus::PickedUp, $courier);
        $wf->transition($order, OrderStatus::OutForDelivery, $courier);
        $wf->transition($order, OrderStatus::Delivered, $courier);

        $this->fakeCinetPay('16');
        $this->post("/suivi/{$order->track_token}/solde")->assertRedirect('https://checkout.cinetpay.test/pay');
        $bal = $order->payments()->where('kind', 'balance')->firstOrFail();
        $this->post('/cinetpay/notify', ['cpm_trans_id' => $bal->provider_tx]);

        $this->assertSame(OrderStatus::CommissionPending, $order->fresh()->status);
        $this->assertSame(0.0, $aff->availableBalance());

        $this->travel(25)->hours();
        $this->artisan('musaf:release-commissions')->assertSuccessful();
        $this->assertSame(OrderStatus::CommissionAvailable, $order->fresh()->status);
        $this->assertSame(3.0, $aff->availableBalance());
    }
}
