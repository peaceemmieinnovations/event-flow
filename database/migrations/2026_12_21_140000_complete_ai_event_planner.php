<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_plans', function (Blueprint $table): void {
            if (! Schema::hasColumn('event_plans', 'idea')) {
                $table->text('idea')->nullable()->after('goal');
                $table->string('format', 20)->default('in_person')->after('idea');
                $table->string('venue_name')->nullable()->after('format');
                $table->string('venue_address')->nullable()->after('venue_name');
                $table->time('start_time')->nullable()->after('venue_address');
                $table->time('end_time')->nullable()->after('start_time');
                $table->string('ticket_mode', 20)->default('paid')->after('end_time');
            }
        });
    }

    public function down(): void
    {
        Schema::table('event_plans', function (Blueprint $table): void {
            $table->dropColumn(['idea', 'format', 'venue_name', 'venue_address', 'start_time', 'end_time', 'ticket_mode']);
        });
    }
};
