<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CryptoCharge extends Model {
 protected $fillable=['payment_id','asset','network','address','amount_crypto','status','tx_hash','expires_at']; protected function casts():array{return['expires_at'=>'datetime'];} public function payment(){return $this->belongsTo(Payment::class);}
}
