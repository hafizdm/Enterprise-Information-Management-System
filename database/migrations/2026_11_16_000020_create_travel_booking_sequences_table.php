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
        Schema::create('travel_booking_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('period_ym', 6);
            $table->unsignedInteger('current_sequence')->default(0);
            $table->timestamps();

            $table->unique('period_ym', 'uk_tbs_period');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('travel_booking_sequences');
    }
};
