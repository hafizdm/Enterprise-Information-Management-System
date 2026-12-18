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
        Schema::create('vendor_email_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('travel_inquiry_id')->constrained('travel_inquiries')->cascadeOnDelete();
            $table->foreignId('travel_booking_id')->nullable()->constrained('travel_bookings')->nullOnDelete();
            $table->enum('direction', ['inbound', 'outbound']);
            $table->string('sender_email');
            $table->string('recipient_email');
            $table->string('subject', 500);
            $table->text('body_preview')->nullable();
            $table->longText('body_html')->nullable();
            $table->longText('body_text')->nullable();
            $table->string('graph_message_id', 255)->nullable()->index();
            $table->string('graph_conversation_id', 255)->nullable()->index();
            $table->string('internet_message_id', 255)->nullable()->unique();
            $table->string('in_reply_to', 255)->nullable();
            $table->boolean('has_attachments')->default(false);
            $table->string('matching_status', 50)->default('matched'); // matched, needs_manual_review, unmatched
            $table->text('manual_review_notes')->nullable();
            $table->foreignId('manual_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('manual_reviewed_at')->nullable();
            $table->timestamp('sent_or_received_at');
            $table->timestamps();

            $table->index(['travel_inquiry_id', 'direction']);
            $table->index(['sender_email', 'sent_or_received_at']);
        });

        Schema::create('vendor_email_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_email_message_id')->constrained('vendor_email_messages')->cascadeOnDelete();
            $table->string('attachment_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('file_path', 500);
            $table->string('graph_attachment_id', 255)->nullable();
            $table->boolean('is_inline')->default(false);
            $table->timestamps();

            $table->index('vendor_email_message_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_email_attachments');
        Schema::dropIfExists('vendor_email_messages');
    }
};
