<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PromoCode extends Model {
 protected $fillable=['event_id','code','percent_off','amount_off','max_uses','used_count','expires_at','active']; protected function casts():array{return['expires_at'=>'datetime','active'=>'boolean'];} public function event(){return $this->belongsTo(Event::class);} public function usable():bool{return $this->active&&(!$this->expires_at||$this->expires_at->isFuture())&&($this->max_uses===null||$this->used_count<$this->max_uses);}
}
