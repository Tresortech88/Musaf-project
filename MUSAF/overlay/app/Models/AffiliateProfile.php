<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AffiliateProfile extends Model
{
    protected $guarded = [];
    protected $casts = ['channels' => 'array'];
    public function user() { return $this->belongsTo(User::class); }
}
