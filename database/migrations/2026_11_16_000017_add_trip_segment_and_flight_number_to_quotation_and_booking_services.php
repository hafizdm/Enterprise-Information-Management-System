<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vendor_quotation_services', function (Blueprint $table) {
            if (!Schema::hasColumn('vendor_quotation_services', 'trip_segment')) {
                $table->string('trip_segment', 20)->nullable()->after('service_type');
            }

            if (!Schema::hasColumn('vendor_quotation_services', 'flight_number')) {
                $table->string('flight_number', 100)->nullable()->after('service_name');
            }
        });

        Schema::table('travel_booking_services', function (Blueprint $table) {
            if (!Schema::hasColumn('travel_booking_services', 'trip_segment')) {
                $table->string('trip_segment', 20)->nullable()->after('service_type');
            }

            if (!Schema::hasColumn('travel_booking_services', 'flight_number')) {
                $table->string('flight_number', 100)->nullable()->after('service_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_booking_services', function (Blueprint $table) {
            foreach (['flight_number', 'trip_segment'] as $col) {
                if (Schema::hasColumn('travel_booking_services', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('vendor_quotation_services', function (Blueprint $table) {
            foreach (['flight_number', 'trip_segment'] as $col) {
                if (Schema::hasColumn('vendor_quotation_services', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
