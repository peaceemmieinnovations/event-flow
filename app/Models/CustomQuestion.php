<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CustomQuestion extends Model {
 protected $fillable=['event_id','label','type','required','options','sort']; protected function casts():array{return['required'=>'boolean','options'=>'array'];} public function event(){return $this->belongsTo(Event::class);}
}
