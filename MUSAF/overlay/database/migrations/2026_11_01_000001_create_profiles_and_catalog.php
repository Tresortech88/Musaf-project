<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('merchant_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('business_name');
            $t->string('address');
            $t->string('status', 20)->default('pending'); // pending | verifying | approved | rejected | info_required
            $t->text('admin_note')->nullable();
            $t->timestamps();
        });
        Schema::create('affiliate_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('code', 12)->unique(); // AFF2451
            $t->text('motivation')->nullable();
            $t->json('channels')->nullable();
            $t->string('audience', 40)->nullable();
            $t->string('status', 20)->default('pending'); // pending | approved | rejected | info_required
            $t->text('admin_note')->nullable();
            $t->timestamps();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('merchant_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('emoji', 8)->nullable();
            $t->string('image_path')->nullable();
            $t->decimal('base_price', 10, 2);           // prix fixé par le commerçant
            $t->decimal('price', 10, 2);                // prix client fixé par MUSAF
            $t->decimal('affiliate_commission', 10, 2); // par unité
            $t->decimal('logistics_fee', 10, 2);        // par commande
            $t->unsignedInteger('stock')->default(0);
            $t->string('status', 20)->default('pending')->index(); // pending | active | rejected
            $t->timestamps();
        });
        Schema::create('affiliate_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('affiliate_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('code', 16)->unique();
            $t->unsignedInteger('clicks')->default(0);
            $t->timestamps();
            $t->unique(['affiliate_id', 'product_id']);
        });
        Schema::create('link_clicks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('affiliate_link_id')->constrained()->cascadeOnDelete();
            $t->string('ip_hash', 64)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }
    public function down(): void
    {
        foreach (['link_clicks', 'affiliate_links', 'products', 'categories', 'affiliate_profiles', 'merchant_profiles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
