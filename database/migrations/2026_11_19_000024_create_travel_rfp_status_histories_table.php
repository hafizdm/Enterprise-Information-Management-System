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
        Schema::create('travel_rfp_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('travel_rfp_id')->constrained('travel_rfps')->cascadeOnDelete();
            $table->string('from_status', 50);
            $table->string('to_status', 50);
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->date('payment_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('travel_rfp_id', 'idx_rfp_histories_rfp');
            $table->index('created_at', 'idx_rfp_histories_created');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('travel_rfp_status_histories');
    }
};
