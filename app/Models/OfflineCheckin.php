<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OfflineCheckin extends Model {
 protected $fillable=['client_uuid','event_id','ticket_id','checkin_device_id','lookup_hash','result','checked_in_at_client','synced_at']; protected function casts():array{return['checked_in_at_client'=>'datetime','synced_at'=>'datetime'];}
}
