<?php
namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];
    protected $casts = [
        'status' => OrderStatus::class,
        'delivered_at' => 'datetime',
        'commission_available_at' => 'datetime',
        'unit_price' => 'float', 'unit_base_price' => 'float', 'unit_commission' => 'float',
        'logistics_fee' => 'float', 'total' => 'float', 'deposit_amount' => 'float', 'balance_amount' => 'float',
    ];

    public function product() { return $this->belongsTo(Product::class); }
    public function merchant() { return $this->belongsTo(User::class, 'merchant_id'); }
    public function affiliate() { return $this->belongsTo(User::class, 'affiliate_id'); }
    public function courier() { return $this->belongsTo(User::class, 'courier_id'); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function histories() { return $this->hasMany(OrderStatusHistory::class)->orderBy('id'); }
    public function ledger() { return $this->hasMany(LedgerEntry::class); }
    public function disputes() { return $this->hasMany(Dispute::class); }
}
