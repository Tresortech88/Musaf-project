<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];
    protected $casts = ['base_price' => 'float', 'price' => 'float', 'affiliate_commission' => 'float', 'logistics_fee' => 'float'];

    public function merchant() { return $this->belongsTo(User::class, 'merchant_id'); }
    public function category() { return $this->belongsTo(Category::class); }

    public function scopeActive($q) { return $q->where('status', 'active'); }

    /** Règle 8 : un produit hors stock ne peut plus recevoir de nouvelles ventes ni de promotion. */
    public function isPurchasable(): bool { return $this->status === 'active' && $this->stock > 0; }
}
