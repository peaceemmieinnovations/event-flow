<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CheckinDevice extends Model {
 protected $fillable=['event_id','user_id','name','device_key_hash','last_seen_at']; protected $hidden=['device_key_hash']; protected function casts():array{return['last_seen_at'=>'datetime'];} public function event(){return $this->belongsTo(Event::class);}
}
