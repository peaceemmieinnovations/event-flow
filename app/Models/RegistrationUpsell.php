<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RegistrationUpsell extends Model {
 protected $fillable=['registration_id','upsell_id','quantity','amount']; public function registration(){return $this->belongsTo(Registration::class);} public function upsell(){return $this->belongsTo(Upsell::class);}
}
