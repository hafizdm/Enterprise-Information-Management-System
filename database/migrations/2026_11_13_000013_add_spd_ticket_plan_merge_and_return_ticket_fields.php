<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('spds', function (Blueprint $table) {
            if (!Schema::hasColumn('spds', 'ticket_booking_plan')) {
                $table->string('ticket_booking_plan', 20)->default('pp')->after('preferred_hotel');
            }
        });

        Schema::table('travel_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('travel_requests', 'ticket_booking_plan')) {
                $table->string('ticket_booking_plan', 20)->default('pp')->after('return_date');
            }
            if (!Schema::hasColumn('travel_requests', 'is_auto_synced')) {
                $table->boolean('is_auto_synced')->default(false)->after('status');
            }
        });

        if (!Schema::hasTable('travel_request_spds')) {
            Schema::create('travel_request_spds', function (Blueprint $table) {
                $table->id();
                $table->foreignId('travel_request_id')->constrained('travel_requests')->cascadeOnDelete();
                $table->foreignId('spd_id')->constrained('spds')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['travel_request_id', 'spd_id']);
            });

            // Backfill existing TravelRequests that already have spd_id
            $existingRows = DB::table('travel_requests')
                ->whereNotNull('spd_id')
                ->select('id', 'spd_id', 'created_at', 'updated_at')
                ->get();

            $now = now();
            foreach ($existingRows as $row) {
                DB::table('travel_request_spds')->insertOrIgnore([
                    'travel_request_id' => $row->id,
                    'spd_id' => $row->spd_id,
                    'created_at' => $row->created_at ?? $now,
                    'updated_at' => $row->updated_at ?? $now,
                ]);
            }
        }

        Schema::table('travel_request_passengers', function (Blueprint $table) {
            if (!Schema::hasColumn('travel_request_passengers', 'spd_id')) {
                $table->foreignId('spd_id')->nullable()->after('travel_request_id')->constrained('spds')->nullOnDelete();
            }
            if (!Schema::hasColumn('travel_request_passengers', 'project_id')) {
                $table->foreignId('project_id')->nullable()->after('employee_id')->constrained('projects')->nullOnDelete();
            }
            if (!Schema::hasColumn('travel_request_passengers', 'origin')) {
                $table->string('origin')->nullable()->after('specific_needs');
            }
            if (!Schema::hasColumn('travel_request_passengers', 'destination')) {
                $table->string('destination')->nullable()->after('origin');
            }
            if (!Schema::hasColumn('travel_request_passengers', 'departure_date')) {
                $table->date('departure_date')->nullable()->after('destination');
            }
            if (!Schema::hasColumn('travel_request_passengers', 'return_date')) {
                $table->date('return_date')->nullable()->after('departure_date');
            }
            if (!Schema::hasColumn('travel_request_passengers', 'ticket_booking_plan')) {
                $table->string('ticket_booking_plan', 20)->default('pp')->after('return_date');
            }
            if (!Schema::hasColumn('travel_request_passengers', 'preferred_airline')) {
                $table->string('preferred_airline', 100)->nullable()->after('ticket_booking_plan');
            }
            if (!Schema::hasColumn('travel_request_passengers', 'preferred_hotel')) {
                $table->string('preferred_hotel', 100)->nullable()->after('preferred_airline');
            }
        });

        Schema::table('travel_bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_quotation_package_id')->nullable()->change();
            if (!Schema::hasColumn('travel_bookings', 'booking_type')) {
                $table->string('booking_type', 20)->default('departure')->after('booking_number');
            }
        });

        Schema::table('travel_tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('travel_tickets', 'travel_request_passenger_id')) {
                $table->foreignId('travel_request_passenger_id')->nullable()->after('travel_booking_id')->constrained('travel_request_passengers')->nullOnDelete();
            }
            if (!Schema::hasColumn('travel_tickets', 'trip_direction')) {
                $table->string('trip_direction', 20)->default('departure')->after('ticket_type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('travel_tickets', 'travel_request_passenger_id')) {
                $table->dropConstrainedForeignId('travel_request_passenger_id');
            }
            if (Schema::hasColumn('travel_tickets', 'trip_direction')) {
                $table->dropColumn('trip_direction');
            }
        });

        Schema::table('travel_bookings', function (Blueprint $table) {
            if (Schema::hasColumn('travel_bookings', 'booking_type')) {
                $table->dropColumn('booking_type');
            }
        });

        Schema::table('travel_request_passengers', function (Blueprint $table) {
            if (Schema::hasColumn('travel_request_passengers', 'spd_id')) {
                $table->dropConstrainedForeignId('spd_id');
            }
            if (Schema::hasColumn('travel_request_passengers', 'project_id')) {
                $table->dropConstrainedForeignId('project_id');
            }
            foreach (['origin', 'destination', 'departure_date', 'return_date', 'ticket_booking_plan', 'preferred_airline', 'preferred_hotel'] as $col) {
                if (Schema::hasColumn('travel_request_passengers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('travel_request_spds');

        Schema::table('travel_requests', function (Blueprint $table) {
            foreach (['ticket_booking_plan', 'is_auto_synced'] as $col) {
                if (Schema::hasColumn('travel_requests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('spds', function (Blueprint $table) {
            if (Schema::hasColumn('spds', 'ticket_booking_plan')) {
                $table->dropColumn('ticket_booking_plan');
            }
        });
    }
};
