<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class IntegrationDelivery extends Model {
 protected $fillable=['integration_id','event_name','payload','response_status','status']; protected function casts():array{return['payload'=>'array'];}
}
