<?php
namespace App\Models;use Illuminate\Database\Eloquent\Model;
class EventTable extends Model{protected $fillable=['event_id','name','capacity','price_amount','pos_x','pos_y','shape'];
 public function event(){return $this->belongsTo(Event::class);} public function seats(){return $this->hasMany(TableSeat::class);}
 public static function generate(Event $event,int $tables,int $perTable,?int $price=null):void{
  for($i=1;$i<=$tables;$i++){ $t=self::create(['event_id'=>$event->id,'name'=>'Table '.$i,'capacity'=>$perTable,'price_amount'=>$price,'pos_x'=>($i-1)%5,'pos_y'=>intdiv($i-1,5)]);
   for($s=1;$s<=$perTable;$s++) TableSeat::create(['event_table_id'=>$t->id,'event_id'=>$event->id,'label'=>'T'.$i.'-S'.$s]); } }
}
