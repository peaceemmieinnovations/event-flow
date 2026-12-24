<?php
use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\{DB,Schema};
return new class extends Migration{
 public function up():void{ Schema::table('registrations',fn(Blueprint $t)=>$t->timestamp('inventory_reserved_at')->nullable());
  // Legacy confirmed orders already counted in sold_count; mark reserved so settle/replay never double-counts.
  DB::table('registrations')->whereIn('status',['confirmed','attended'])->update(['inventory_reserved_at'=>DB::raw('registered_at')]); }
 public function down():void{ Schema::table('registrations',fn(Blueprint $t)=>$t->dropColumn('inventory_reserved_at')); }
};
