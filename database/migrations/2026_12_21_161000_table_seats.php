<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Database\Schema\Blueprint;use Illuminate\Support\Facades\Schema;
return new class extends Migration{
 public function up():void{
  Schema::create('event_tables',function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->string('name');$t->unsignedInteger('capacity')->default(8);$t->unsignedBigInteger('price_amount')->nullable();$t->integer('pos_x')->default(0);$t->integer('pos_y')->default(0);$t->string('shape')->default('round');$t->timestamps();});
  Schema::create('table_seats',function(Blueprint $t){$t->id();$t->foreignId('event_table_id')->constrained()->cascadeOnDelete();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->string('label');$t->string('status')->default('available')->index();$t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();$t->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();$t->string('hold_token')->nullable()->index();$t->timestamp('held_until')->nullable();$t->timestamps();$t->unique(['event_table_id','label']);});
  Schema::table('tickets',function(Blueprint $t){$t->foreignId('table_seat_id')->nullable()->constrained()->nullOnDelete();$t->string('seat_label')->nullable();});
  Schema::table('registrations',function(Blueprint $t){$t->json('seat_ids')->nullable();});
 }
 public function down():void{
  Schema::table('registrations',fn(Blueprint $t)=>$t->dropColumn('seat_ids'));
  Schema::table('tickets',function(Blueprint $t){$t->dropConstrainedForeignId('table_seat_id');$t->dropColumn('seat_label');});
  Schema::dropIfExists('table_seats');Schema::dropIfExists('event_tables');
 }
};
