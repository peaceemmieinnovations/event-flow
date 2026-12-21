<?php
namespace App\Models;use Illuminate\Database\Eloquent\Model;
class TableSeat extends Model{protected $fillable=['event_table_id','event_id','label','status','registration_id','ticket_id','hold_token','held_until'];
 protected function casts():array{return['held_until'=>'datetime'];}
 public function table(){return $this->belongsTo(EventTable::class,'event_table_id');}
 public function effectiveStatus():string{ return ($this->status==='reserved'&&$this->held_until?->isPast())?'available':$this->status; }
}
