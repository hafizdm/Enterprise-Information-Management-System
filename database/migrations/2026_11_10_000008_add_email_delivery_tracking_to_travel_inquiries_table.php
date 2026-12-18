<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds email delivery tracking to travel inquiries.
 *
 * - status: enum -> string(20) so new delivery states (pending, queued, failed)
 *   can be stored. Existing values ('sent', 'quoted', ...) are preserved as-is.
 * - sent_at: becomes nullable; it is only filled after the mail transport
 *   reports success. Existing values are preserved.
 * - New tracking columns are nullable/defaulted so existing rows are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('travel_inquiries', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
            $table->timestamp('sent_at')->nullable()->default(null)->change();
        });

        Schema::table('travel_inquiries', function (Blueprint $table) {
            $table->string('recipient_email')->nullable()->after('vendor_id');
            $table->timestamp('email_queued_at')->nullable()->after('sent_at');
            $table->unsignedSmallInteger('email_attempts')->default(0)->after('email_queued_at');
            $table->timestamp('email_failed_at')->nullable()->after('email_attempts');
            $table->string('email_last_error', 500)->nullable()->after('email_failed_at');
        });
    }

    public function down(): void
    {
        Schema::table('travel_inquiries', function (Blueprint $table) {
            $table->dropColumn([
                'recipient_email',
                'email_queued_at',
                'email_attempts',
                'email_failed_at',
                'email_last_error',
            ]);
        });
    }
};
