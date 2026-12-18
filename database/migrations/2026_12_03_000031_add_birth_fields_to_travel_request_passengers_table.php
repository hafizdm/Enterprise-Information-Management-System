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
            if (!Schema::hasColumn('travel_request_passengers', 'place_of_birth')) {
                $table->string('place_of_birth', 255)->nullable()->after('gender');
            }

            if (!Schema::hasColumn('travel_request_passengers', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('place_of_birth');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_request_passengers', function (Blueprint $table) {
            if (Schema::hasColumn('travel_request_passengers', 'date_of_birth')) {
                $table->dropColumn('date_of_birth');
            }

            if (Schema::hasColumn('travel_request_passengers', 'place_of_birth')) {
                $table->dropColumn('place_of_birth');
            }
        });
    }
};
