<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AffiliateLink extends Model
{
    protected $guarded = [];

    public function affiliate() { return $this->belongsTo(User::class, 'affiliate_id'); }
    public function product() { return $this->belongsTo(Product::class); }

    /** Association unique affilié + produit : le code est généré côté serveur, jamais modifiable par l'affilié (règle 6). */
    public static function forAffiliate(User $affiliate, Product $product): self
    {
        return self::firstOrCreate(
            ['affiliate_id' => $affiliate->id, 'product_id' => $product->id],
            ['code' => strtoupper(Str::random(8))]
        );
    }
}
