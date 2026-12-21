<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ServiceRequest extends Model {
 protected $fillable=['event_id','user_id','type','details','status','quote_amount','currency']; public const TYPES=['mobility','security','management','venue','staffing']; public function event(){return $this->belongsTo(Event::class);}
}
