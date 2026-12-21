<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Refund extends Model {
 protected $fillable=['payment_id','registration_id','amount','currency','status','reason','gateway_reference']; public function payment(){return $this->belongsTo(Payment::class);}
}
