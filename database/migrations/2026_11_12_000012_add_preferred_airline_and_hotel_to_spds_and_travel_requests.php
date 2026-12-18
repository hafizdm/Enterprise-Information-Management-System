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
        Schema::table('spds', function (Blueprint $table) {
            $table->string('preferred_airline', 100)->nullable()->after('transportation');
            $table->string('preferred_hotel', 100)->nullable()->after('preferred_airline');
        });

        Schema::table('travel_requests', function (Blueprint $table) {
            $table->string('preferred_airline', 100)->nullable()->after('destination');
            $table->string('preferred_hotel', 100)->nullable()->after('preferred_airline');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spds', function (Blueprint $table) {
            $table->dropColumn(['preferred_airline', 'preferred_hotel']);
        });

        Schema::table('travel_requests', function (Blueprint $table) {
            $table->dropColumn(['preferred_airline', 'preferred_hotel']);
        });
    }
};
