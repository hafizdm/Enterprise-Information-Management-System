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
            if (!Schema::hasColumn('travel_request_passengers', 'travel_purpose')) {
                $table->string('travel_purpose', 30)->nullable()->after('specific_needs');
                $table->index('travel_purpose', 'idx_trp_travel_purpose');
            }

            if (!Schema::hasColumn('travel_request_passengers', 'return_travel_purpose')) {
                $table->string('return_travel_purpose', 30)->nullable()->after('travel_purpose');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_request_passengers', function (Blueprint $table) {
            if (Schema::hasColumn('travel_request_passengers', 'return_travel_purpose')) {
                $table->dropColumn('return_travel_purpose');
            }

            if (Schema::hasColumn('travel_request_passengers', 'travel_purpose')) {
                $table->dropIndex('idx_trp_travel_purpose');
                $table->dropColumn('travel_purpose');
            }
        });
    }
};
