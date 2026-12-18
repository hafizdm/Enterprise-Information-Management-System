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
        Schema::table('travel_bookings', function (Blueprint $table) {
            $table->string('service_category', 30)->nullable()->after('booking_type');
            $table->string('graph_conversation_id', 255)->nullable()->after('notes');
            $table->string('graph_draft_message_id', 255)->nullable()->after('graph_conversation_id');

            $table->index('service_category');
            $table->index('graph_conversation_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_bookings', function (Blueprint $table) {
            $table->dropIndex(['service_category']);
            $table->dropIndex(['graph_conversation_id']);
            $table->dropColumn(['service_category', 'graph_conversation_id', 'graph_draft_message_id']);
        });
    }
};
