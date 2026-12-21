<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TicketTier extends Model {
 protected $fillable=['event_id','name','price_amount','currency','inventory','sold_count','sales_start_at','sales_end_at','sort']; protected function casts():array{return['sales_start_at'=>'datetime','sales_end_at'=>'datetime'];} public function event(){return $this->belongsTo(Event::class);} public function remaining():?int{return $this->inventory===null?null:max(0,$this->inventory-$this->sold_count);} public function onSale():bool{return (!$this->sales_start_at||$this->sales_start_at->isPast())&&(!$this->sales_end_at||$this->sales_end_at->isFuture())&&($this->remaining()===null||$this->remaining()>0);}
}
