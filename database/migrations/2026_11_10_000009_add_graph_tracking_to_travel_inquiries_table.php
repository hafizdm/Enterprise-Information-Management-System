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
        Schema::table('travel_inquiries', function (Blueprint $table) {
            $table->string('sender_email')->nullable()->after('recipient_email');
            $table->string('graph_message_id', 255)->nullable()->after('recipient_email');
            $table->string('graph_conversation_id', 255)->nullable()->after('graph_message_id')->index();
            $table->string('internet_message_id', 255)->nullable()->after('graph_conversation_id')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_inquiries', function (Blueprint $table) {
            $table->dropIndex(['graph_conversation_id']);
            $table->dropIndex(['internet_message_id']);
            $table->dropColumn([
                'sender_email',
                'graph_message_id',
                'graph_conversation_id',
                'internet_message_id',
            ]);
        });
    }
};
