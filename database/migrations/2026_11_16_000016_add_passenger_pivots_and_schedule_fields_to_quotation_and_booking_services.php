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
            $table->date('service_date')->nullable()->change();

            if (!Schema::hasColumn('vendor_quotation_services', 'service_end_date')) {
                $table->date('service_end_date')->nullable()->after('service_date');
            }

            if (!Schema::hasColumn('vendor_quotation_services', 'service_time')) {
                $table->string('service_time', 100)->nullable()->after('service_end_date');
            }
        });

        Schema::table('travel_booking_services', function (Blueprint $table) {
            if (!Schema::hasColumn('travel_booking_services', 'service_date')) {
                $table->date('service_date')->nullable()->after('service_name');
            }

            if (!Schema::hasColumn('travel_booking_services', 'service_end_date')) {
                $table->date('service_end_date')->nullable()->after('service_date');
            }

            if (!Schema::hasColumn('travel_booking_services', 'service_time')) {
                $table->string('service_time', 100)->nullable()->after('service_end_date');
            }

            if (!Schema::hasColumn('travel_booking_services', 'service_details')) {
                $table->text('service_details')->nullable()->after('service_time');
            }
        });

        if (!Schema::hasTable('vendor_quotation_service_passengers')) {
            Schema::create('vendor_quotation_service_passengers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendor_quotation_service_id');
                $table->unsignedBigInteger('travel_request_passenger_id');
                $table->timestamps();

                $table->foreign('vendor_quotation_service_id', 'vqs_pax_vqs_id_fk')
                    ->references('id')
                    ->on('vendor_quotation_services')
                    ->cascadeOnDelete();

                $table->foreign('travel_request_passenger_id', 'vqs_pax_trp_id_fk')
                    ->references('id')
                    ->on('travel_request_passengers')
                    ->cascadeOnDelete();

                $table->unique(
                    ['vendor_quotation_service_id', 'travel_request_passenger_id'],
                    'vqs_pax_unique'
                );
            });
        }

        if (!Schema::hasTable('travel_booking_service_passengers')) {
            Schema::create('travel_booking_service_passengers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('travel_booking_service_id');
                $table->unsignedBigInteger('travel_request_passenger_id');
                $table->timestamps();

                $table->foreign('travel_booking_service_id', 'tbs_pax_tbs_id_fk')
                    ->references('id')
                    ->on('travel_booking_services')
                    ->cascadeOnDelete();

                $table->foreign('travel_request_passenger_id', 'tbs_pax_trp_id_fk')
                    ->references('id')
                    ->on('travel_request_passengers')
                    ->cascadeOnDelete();

                $table->unique(
                    ['travel_booking_service_id', 'travel_request_passenger_id'],
                    'tbs_pax_unique'
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('travel_booking_service_passengers');
        Schema::dropIfExists('vendor_quotation_service_passengers');

        Schema::table('travel_booking_services', function (Blueprint $table) {
            foreach (['service_details', 'service_time', 'service_end_date', 'service_date'] as $col) {
                if (Schema::hasColumn('travel_booking_services', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('vendor_quotation_services', function (Blueprint $table) {
            foreach (['service_time', 'service_end_date'] as $col) {
                if (Schema::hasColumn('vendor_quotation_services', $col)) {
                    $table->dropColumn($col);
                }
            }

            $table->date('service_date')->nullable(false)->change();
        });
    }
};
