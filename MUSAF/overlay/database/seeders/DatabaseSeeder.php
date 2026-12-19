<?php
namespace Database\Seeders;

use App\Enums\Role;
use App\Models\AffiliateProfile;
use App\Models\Category;
use App\Models\MerchantProfile;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Admin MUSAF', 'phone' => '990000000', 'password' => 'password', 'role' => Role::Admin, 'status' => 'active']);
        User::create(['name' => 'Patrick Ilunga', 'phone' => '850000001', 'password' => 'password', 'role' => Role::Courier, 'status' => 'active']);

        $aline = User::create(['name' => 'Aline Kabeya', 'phone' => '891234567', 'password' => 'password', 'role' => Role::Affiliate, 'status' => 'active']);
        AffiliateProfile::create(['user_id' => $aline->id, 'code' => 'AFF2451', 'motivation' => 'Réseau WhatsApp actif', 'channels' => ['WhatsApp', 'TikTok'], 'audience' => '500 à 2 000', 'status' => 'approved']);

        $m = [];
        foreach ([['Kalele', '970000001', 'Boutique Kalele', 'Av. Kambove'], ['Nzuzi', '970000002', 'Mama Nzuzi', 'Marché Central'], ['Tembo', '970000003', 'Maison Tembo', 'Av. Kasa-Vubu']] as [$k, $tel, $biz, $addr]) {
            $u = User::create(['name' => $biz, 'phone' => $tel, 'password' => 'password', 'role' => Role::Merchant, 'status' => 'active']);
            MerchantProfile::create(['user_id' => $u->id, 'business_name' => $biz, 'address' => $addr . ', Lubumbashi', 'status' => 'approved']);
            $m[$k] = $u->id;
        }

        $cats = [];
        foreach (['Électronique', 'Mode', 'Maison', 'Beauté'] as $c) {
            $cats[$c] = Category::create(['name' => $c, 'slug' => Str::slug($c)])->id;
        }

        // [nom, catégorie, marchand, base, prix client, commission affilié, frais logistique, stock, emoji, description]
        $rows = [
            ['Écouteurs sans fil X2', 'Électronique', 'Kalele', 20, 28, 4, 2, 24, '🎧', 'Réduction de bruit, 20 h d’autonomie, compatibles Android et iOS.'],
            ['Sac à dos urbain', 'Mode', 'Kalele', 16, 22, 3, 1.5, 12, '🎒', 'Étanche, compartiment ordinateur 15 pouces, bretelles renforcées.'],
            ['Montre connectée Lite', 'Électronique', 'Kalele', 40, 55, 8, 3, 8, '⌚', 'Suivi du sport et du sommeil, notifications, 7 jours d’autonomie.'],
            ['Chargeur solaire 20W', 'Électronique', 'Kalele', 12, 17, 2.5, 1.5, 0, '🔋', 'Panneau pliable, double sortie USB.'],
            ['Robe wax premium', 'Mode', 'Nzuzi', 25, 36, 6, 2, 15, '👗', 'Tissu wax authentique, coupe sur mesure disponible.'],
            ['Blender 600W', 'Maison', 'Tembo', 30, 42, 6, 3.5, 6, '🥤', 'Bol 1,5 L, deux vitesses, lames inox.'],
            ['Huile de coco bio 500 ml', 'Beauté', 'Nzuzi', 6, 9, 1.5, 0.5, 40, '🥥', 'Pressée à froid, soin cheveux et peau.'],
            ['Lampe LED rechargeable', 'Maison', 'Kalele', 9, 13, 2, 1, 3, '💡', 'Autonomie 12 h, trois intensités, port USB-C.'],
        ];
        foreach ($rows as [$n, $c, $mk, $base, $price, $com, $log, $stock, $emoji, $desc]) {
            Product::create([
                'merchant_id' => $m[$mk], 'category_id' => $cats[$c], 'name' => $n, 'slug' => Str::slug($n), 'description' => $desc, 'emoji' => $emoji,
                'base_price' => $base, 'price' => $price, 'affiliate_commission' => $com, 'logistics_fee' => $log, 'stock' => $stock, 'status' => 'active',
            ]);
        }
    }
}
