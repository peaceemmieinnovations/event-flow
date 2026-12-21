<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AffiliateCommission extends Model {
 protected $fillable=['affiliate_id','registration_id','amount','currency','status']; public function affiliate(){return $this->belongsTo(Affiliate::class);} public function registration(){return $this->belongsTo(Registration::class);}
}
