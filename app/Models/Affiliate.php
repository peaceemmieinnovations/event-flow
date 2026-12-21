<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Affiliate extends Model {
 protected $fillable=['user_id','code','percent','active']; protected function casts():array{return['active'=>'boolean'];} public function user(){return $this->belongsTo(User::class);} public function commissions(){return $this->hasMany(AffiliateCommission::class);}
}
