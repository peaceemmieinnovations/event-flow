<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Integration extends Model {
 protected $fillable=['user_id','provider','webhook_url','secret_hash','events','active']; protected $hidden=['secret_hash']; protected function casts():array{return['events'=>'array','active'=>'boolean'];} public function deliveries(){return $this->hasMany(IntegrationDelivery::class);}
}
