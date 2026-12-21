<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payout extends Model {
 protected $fillable=['user_id','event_id','amount','currency','status','bank_code','account_number','account_name','reference','gateway_reference','paid_at']; protected function casts():array{return['paid_at'=>'datetime'];} public function maskedAccount():string{return '••••'.substr($this->account_number,-4);}
}
