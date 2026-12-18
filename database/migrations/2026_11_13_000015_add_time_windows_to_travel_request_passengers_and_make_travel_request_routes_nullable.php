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
        Schema::table('travel_request_passengers', function (Blueprint $table) {
            if (!Schema::hasColumn('travel_request_passengers', 'departure_time_window')) {
                $table->string('departure_time_window', 100)->nullable()->after('departure_date');
            }
            if (!Schema::hasColumn('travel_request_passengers', 'return_time_window')) {
                $table->string('return_time_window', 100)->nullable()->after('return_date');
            }
        });

        Schema::table('travel_requests', function (Blueprint $table) {
            $table->string('origin', 255)->nullable()->change();
            $table->string('destination', 255)->nullable()->change();
            $table->date('departure_date')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_request_passengers', function (Blueprint $table) {
            if (Schema::hasColumn('travel_request_passengers', 'departure_time_window')) {
                $table->dropColumn('departure_time_window');
            }
            if (Schema::hasColumn('travel_request_passengers', 'return_time_window')) {
                $table->dropColumn('return_time_window');
            }
        });

        Schema::table('travel_requests', function (Blueprint $table) {
            $table->string('origin', 255)->nullable(false)->change();
            $table->string('destination', 255)->nullable(false)->change();
            $table->date('departure_date')->nullable(false)->change();
        });
    }
};
