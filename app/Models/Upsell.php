<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Upsell extends Model {
 protected $fillable=['event_id','name','description','price_amount','inventory','sold_count','active']; protected function casts():array{return['active'=>'boolean'];} public function event(){return $this->belongsTo(Event::class);}
}
