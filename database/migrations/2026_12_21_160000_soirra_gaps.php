<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('events', fn(Blueprint $t)=>[
   $t->boolean('requires_approval')->default(false),
   $t->unsignedTinyInteger('affiliate_percent')->default(0),
   $t->boolean('is_featured')->default(false),
   $t->string('format')->default('in_person'),
   $t->string('online_url')->nullable(),
  ]);
  Schema::create('ticket_tiers', function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->string('name');$t->unsignedBigInteger('price_amount')->default(0);$t->string('currency',3)->default('NGN');$t->unsignedInteger('inventory')->nullable();$t->unsignedInteger('sold_count')->default(0);$t->timestamp('sales_start_at')->nullable();$t->timestamp('sales_end_at')->nullable();$t->unsignedInteger('sort')->default(0);$t->timestamps();});
  Schema::create('promo_codes', function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->string('code');$t->unsignedTinyInteger('percent_off')->default(0);$t->unsignedBigInteger('amount_off')->default(0);$t->unsignedInteger('max_uses')->nullable();$t->unsignedInteger('used_count')->default(0);$t->timestamp('expires_at')->nullable();$t->boolean('active')->default(true);$t->timestamps();$t->unique(['event_id','code']);});
  Schema::create('custom_questions', function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->string('label');$t->string('type')->default('text');$t->boolean('required')->default(false);$t->json('options')->nullable();$t->unsignedInteger('sort')->default(0);$t->timestamps();});
  Schema::create('upsells', function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->string('name');$t->text('description')->nullable();$t->unsignedBigInteger('price_amount')->default(0);$t->unsignedInteger('inventory')->nullable();$t->unsignedInteger('sold_count')->default(0);$t->boolean('active')->default(true);$t->timestamps();});
  Schema::table('registrations', function(Blueprint $t){$t->foreignId('ticket_tier_id')->nullable()->constrained()->nullOnDelete();$t->foreignId('promo_code_id')->nullable()->constrained()->nullOnDelete();$t->unsignedBigInteger('discount_amount')->default(0);$t->unsignedBigInteger('total_amount')->nullable();$t->string('approval_status')->default('approved');$t->json('answers')->nullable();$t->string('affiliate_code')->nullable()->index();});
  Schema::create('registration_upsells', function(Blueprint $t){$t->id();$t->foreignId('registration_id')->constrained()->cascadeOnDelete();$t->foreignId('upsell_id')->constrained()->cascadeOnDelete();$t->unsignedInteger('quantity')->default(1);$t->unsignedBigInteger('amount')->default(0);$t->timestamps();});
  Schema::create('checkin_devices', function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->string('name');$t->string('device_key_hash')->unique();$t->timestamp('last_seen_at')->nullable();$t->timestamps();});
  Schema::create('offline_checkins', function(Blueprint $t){$t->id();$t->string('client_uuid')->unique();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();$t->foreignId('checkin_device_id')->nullable()->constrained()->nullOnDelete();$t->string('lookup_hash');$t->string('result');$t->timestamp('checked_in_at_client')->nullable();$t->timestamp('synced_at')->nullable();$t->timestamps();});
  Schema::create('affiliates', function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('code')->unique();$t->unsignedTinyInteger('percent')->default(10);$t->boolean('active')->default(true);$t->timestamps();});
  Schema::create('affiliate_commissions', function(Blueprint $t){$t->id();$t->foreignId('affiliate_id')->constrained()->cascadeOnDelete();$t->foreignId('registration_id')->constrained()->cascadeOnDelete();$t->unsignedBigInteger('amount');$t->string('currency',3)->default('NGN');$t->string('status')->default('pending');$t->timestamps();$t->unique('registration_id');});
  Schema::create('integrations', function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('provider');$t->string('webhook_url');$t->string('secret_hash');$t->json('events')->nullable();$t->boolean('active')->default(true);$t->timestamps();});
  Schema::create('integration_deliveries', function(Blueprint $t){$t->id();$t->foreignId('integration_id')->constrained()->cascadeOnDelete();$t->string('event_name');$t->json('payload');$t->unsignedSmallInteger('response_status')->nullable();$t->string('status')->default('pending');$t->timestamps();});
  Schema::create('payouts', function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('event_id')->nullable()->constrained()->nullOnDelete();$t->unsignedBigInteger('amount');$t->string('currency',3)->default('NGN');$t->string('status')->default('requested');$t->string('bank_code');$t->string('account_number');$t->string('account_name');$t->string('reference')->unique();$t->string('gateway_reference')->nullable();$t->timestamp('paid_at')->nullable();$t->timestamps();});
  Schema::create('refunds', function(Blueprint $t){$t->id();$t->foreignId('payment_id')->constrained()->cascadeOnDelete();$t->foreignId('registration_id')->constrained()->cascadeOnDelete();$t->unsignedBigInteger('amount');$t->string('currency',3)->default('NGN');$t->string('status')->default('requested');$t->string('reason')->nullable();$t->string('gateway_reference')->nullable();$t->timestamps();});
  Schema::create('service_requests', function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->string('type');$t->text('details');$t->string('status')->default('requested');$t->unsignedBigInteger('quote_amount')->nullable();$t->string('currency',3)->default('NGN');$t->timestamps();});
  Schema::create('crypto_charges', function(Blueprint $t){$t->id();$t->foreignId('payment_id')->constrained()->cascadeOnDelete();$t->string('asset');$t->string('network');$t->string('address');$t->string('amount_crypto');$t->string('status')->default('pending');$t->string('tx_hash')->nullable();$t->timestamp('expires_at')->nullable();$t->timestamps();});
  Schema::create('saved_events', function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->timestamps();$t->unique(['user_id','event_id']);});
 }
 public function down(): void {
  foreach(['saved_events','crypto_charges','service_requests','refunds','payouts','integration_deliveries','integrations','affiliate_commissions','affiliates','offline_checkins','checkin_devices','registration_upsells'] as $x) Schema::dropIfExists($x);
  Schema::table('registrations', fn(Blueprint $t)=>$t->dropConstrainedForeignId('ticket_tier_id'));
  Schema::table('registrations', fn(Blueprint $t)=>$t->dropConstrainedForeignId('promo_code_id'));
  Schema::table('registrations', fn(Blueprint $t)=>$t->dropColumn(['discount_amount','total_amount','approval_status','answers','affiliate_code']));
  foreach(['upsells','custom_questions','promo_codes','ticket_tiers'] as $x) Schema::dropIfExists($x);
  Schema::table('events', fn(Blueprint $t)=>$t->dropColumn(['requires_approval','affiliate_percent','is_featured','format','online_url']));
 }
};
