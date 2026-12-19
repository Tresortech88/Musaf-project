<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->string('track_token', 40)->unique();
            $t->foreignId('product_id')->constrained();
            $t->foreignId('merchant_id')->constrained('users');
            $t->foreignId('affiliate_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('affiliate_link_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('customer_name');
            $t->string('customer_phone', 20);
            $t->string('customer_email')->nullable();
            $t->string('commune', 60);
            $t->text('address');
            $t->unsignedInteger('quantity');
            // Instantané des prix au moment de la commande
            $t->decimal('unit_price', 10, 2);
            $t->decimal('unit_base_price', 10, 2);
            $t->decimal('unit_commission', 10, 2);
            $t->decimal('logistics_fee', 10, 2);
            $t->decimal('total', 10, 2);
            $t->decimal('deposit_amount', 10, 2);
            $t->decimal('balance_amount', 10, 2);
            $t->string('currency', 3)->default('USD');
            $t->string('status', 30)->index();
            $t->string('status_before_dispute', 30)->nullable();
            $t->string('pickup_code', 4);
            $t->string('delivery_code', 4);
            $t->timestamp('delivered_at')->nullable();
            $t->timestamp('commission_available_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('order_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('from_status', 30)->nullable();
            $t->string('to_status', 30);
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10);                         // deposit | balance
            $t->decimal('amount', 10, 2);
            $t->string('currency', 3);
            $t->string('provider', 20)->default('cinetpay');
            $t->string('provider_tx', 64)->unique();        // transaction_id envoyé à CinetPay
            $t->string('payment_token')->nullable();
            $t->text('payment_url')->nullable();
            $t->string('status', 20)->default('initiated'); // initiated | waiting | succeeded | failed | review
            $t->string('method', 40)->nullable();
            $t->json('raw')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
        Schema::create('ledger_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('party', 12);                        // supplier | affiliate | logistics | musaf
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('amount', 10, 2);
            $t->string('state', 12)->default('pending');    // pending | blocked | available | paid
            $t->timestamp('available_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'party', 'state']);
        });
        Schema::create('withdrawals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 10, 2);
            $t->string('method', 20);
            $t->string('phone', 20);
            $t->string('status', 12)->default('pending');   // pending | processing | paid | failed
            $t->string('provider_ref')->nullable();
            $t->timestamps();
        });
        Schema::create('disputes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('reason', 60);
            $t->text('details')->nullable();
            $t->string('status', 12)->default('open');      // open | resolved
            $t->string('decision', 20)->nullable();         // refund | reject | redeliver
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['disputes', 'withdrawals', 'ledger_entries', 'payments', 'order_status_histories', 'orders'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
