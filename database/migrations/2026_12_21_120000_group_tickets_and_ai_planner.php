<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A registration is now an order: one buyer, one or more attendees,
        // each attendee holding their own ticket.
        Schema::table('registrations', function (Blueprint $table): void {
            if (! Schema::hasColumn('registrations', 'quantity')) {
                $table->unsignedInteger('quantity')->default(1)->after('reference');
            }
            if (! Schema::hasColumn('registrations', 'buyer_attending')) {
                $table->boolean('buyer_attending')->default(true)->after('quantity');
            }
            if (! Schema::hasColumn('registrations', 'attendees')) {
                // Snapshot of [{first_name,last_name,email,phone}] captured at
                // checkout, so paid orders can issue tickets after payment
                // even if the buyer never returns to the site.
                $table->json('attendees')->nullable()->after('buyer_attending');
            }
        });

        Schema::table('tickets', function (Blueprint $table): void {
            // Many tickets per registration (one per attendee).
            $table->dropUnique('tickets_registration_id_unique');
            $table->index('registration_id');

            if (! Schema::hasColumn('tickets', 'attendee_first_name')) {
                $table->string('attendee_first_name')->nullable()->after('ticket_type');
                $table->string('attendee_last_name')->nullable()->after('attendee_first_name');
                $table->string('attendee_email')->nullable()->index()->after('attendee_last_name');
                $table->string('attendee_phone', 40)->nullable()->after('attendee_email');
            }
            if (! Schema::hasColumn('tickets', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('attendee_phone')
                    ->constrained()->nullOnDelete();
                $table->timestamp('claimed_at')->nullable()->after('user_id');
                $table->timestamp('transferred_at')->nullable()->after('claimed_at');
                $table->unsignedInteger('transfer_count')->default(0)->after('transferred_at');
            }
        });

        // Backfill attendee identity on existing single tickets.
        DB::table('tickets')->orderBy('id')->chunkById(200, function ($tickets): void {
            foreach ($tickets as $ticket) {
                $registration = DB::table('registrations')->find($ticket->registration_id);
                if ($registration) {
                    DB::table('tickets')->where('id', $ticket->id)->update([
                        'attendee_first_name' => $registration->first_name,
                        'attendee_last_name' => $registration->last_name,
                        'attendee_email' => $registration->email,
                        'attendee_phone' => $registration->phone,
                        'user_id' => $registration->user_id,
                    ]);
                }
            }
        });

        Schema::table('communication_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('communication_logs', 'ticket_id')) {
                $table->foreignId('ticket_id')->nullable()->after('registration_id')
                    ->constrained()->nullOnDelete();
            }
        });

        if (! Schema::hasTable('event_plans')) {
            Schema::create('event_plans', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title');
                $table->string('event_type')->default('community');
                $table->string('audience')->nullable();
                $table->unsignedInteger('guest_count')->default(50);
                $table->unsignedBigInteger('budget_amount')->default(0); // minor units
                $table->string('currency', 3)->default('NGN');
                $table->string('city')->nullable();
                $table->date('event_date')->nullable();
                $table->string('goal')->nullable();
                $table->string('status')->default('draft')->index();
                $table->string('ai_provider')->nullable();
                $table->json('plan')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('plan_tasks')) {
            Schema::create('plan_tasks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('event_plan_id')->constrained()->cascadeOnDelete();
                $table->string('phase')->default('planning');
                $table->string('title');
                $table->date('due_date')->nullable();
                $table->string('owner')->nullable();
                $table->boolean('is_done')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('plan_budget_items')) {
            Schema::create('plan_budget_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('event_plan_id')->constrained()->cascadeOnDelete();
                $table->string('category');
                $table->string('label');
                $table->unsignedBigInteger('estimated_amount')->default(0);
                $table->unsignedBigInteger('actual_amount')->default(0);
                $table->boolean('is_paid')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('plan_vendors')) {
            Schema::create('plan_vendors', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('event_plan_id')->constrained()->cascadeOnDelete();
                $table->string('category');
                $table->string('name');
                $table->string('contact')->nullable();
                $table->unsignedBigInteger('quote_amount')->default(0);
                $table->string('status')->default('shortlisted')->index();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_vendors');
        Schema::dropIfExists('plan_budget_items');
        Schema::dropIfExists('plan_tasks');
        Schema::dropIfExists('event_plans');

        Schema::table('communication_logs', function (Blueprint $table): void {
            if (Schema::hasColumn('communication_logs', 'ticket_id')) {
                $table->dropConstrainedForeignId('ticket_id');
            }
        });

        Schema::table('tickets', function (Blueprint $table): void {
            if (Schema::hasColumn('tickets', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
                $table->dropColumn(['claimed_at', 'transferred_at', 'transfer_count']);
            }
            if (Schema::hasColumn('tickets', 'attendee_first_name')) {
                $table->dropColumn([
                    'attendee_first_name', 'attendee_last_name',
                    'attendee_email', 'attendee_phone',
                ]);
            }
        });

        Schema::table('registrations', function (Blueprint $table): void {
            $table->dropColumn(['quantity', 'buyer_attending', 'attendees']);
        });
    }
};
