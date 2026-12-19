<?php
namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'phone', 'email', 'password', 'role', 'status', 'city'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'role' => Role::class, 'phone_verified_at' => 'datetime'];
    }

    public function merchantProfile(): HasOne { return $this->hasOne(MerchantProfile::class); }
    public function affiliateProfile(): HasOne { return $this->hasOne(AffiliateProfile::class); }
    public function products(): HasMany { return $this->hasMany(Product::class, 'merchant_id'); }
    public function ledgerEntries(): HasMany { return $this->hasMany(LedgerEntry::class); }
    public function withdrawals(): HasMany { return $this->hasMany(Withdrawal::class); }

    public function is(Role $role): bool { return $this->role === $role; }

    /** Solde de commission retirable : entrées disponibles moins retraits non échoués. */
    public function availableBalance(string $party = 'affiliate'): float
    {
        $in = (float) $this->ledgerEntries()->where('party', $party)->where('state', 'available')->sum('amount');
        $out = (float) $this->withdrawals()->whereIn('status', ['pending', 'processing', 'paid'])->sum('amount');
        return round($in - $out, 2);
    }
}
