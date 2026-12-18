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
        // 1. Table notification_settings (Cross-module notification configuration headers)
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->string('module', 50)->comment('E.g. travel, hr, procurement, asset');
            $table->string('notification_type', 50)->comment('E.g. outstanding_report, leave_approval');
            $table->string('channel', 20)->default('email')->comment('email, whatsapp, in_app');
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['module', 'notification_type', 'channel'], 'uk_nset_module_type_channel');
            $table->index(['module', 'is_active'], 'idx_nset_module_active');
        });

        // 2. Table notification_recipients (Dynamic TO & CC recipients)
        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_setting_id')
                ->constrained('notification_settings')
                ->cascadeOnDelete();
            $table->enum('recipient_type', ['to', 'cc'])->default('to');
            $table->string('name', 255)->comment('Person, department, or group name');
            $table->string('email', 255)->comment('RFC 5322 valid email address');
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('employee_id')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['notification_setting_id', 'email', 'recipient_type'], 'uk_nrec_setting_email_type');
            $table->index(['notification_setting_id', 'is_active', 'recipient_type'], 'idx_nrec_active_type');
        });

        // 3. Table notification_schedules (Configurable dynamic schedules: weekly, biweekly, monthly)
        Schema::create('notification_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_setting_id')
                ->unique('uk_nsched_setting_id')
                ->constrained('notification_settings')
                ->cascadeOnDelete();
            $table->enum('frequency_type', ['weekly', 'biweekly', 'monthly'])->default('weekly');
            $table->unsignedTinyInteger('day_of_week')->nullable()->comment('1=Senin, 2=Selasa, ..., 7=Minggu');
            $table->time('time_of_day')->default('08:00:00');
            $table->string('timezone', 50)->default('Asia/Jakarta');
            $table->date('anchor_date')->nullable()->comment('Reference date for 14-day biweekly interval');
            $table->enum('monthly_type', ['day_of_month', 'day_pattern'])->nullable()->default('day_of_month');
            $table->unsignedTinyInteger('day_of_month')->nullable()->comment('1-31 calendar date of month');
            $table->enum('monthly_week_ordinal', ['first', 'second', 'third', 'fourth', 'last'])->nullable()->comment('Week ordinal for pattern');
            $table->unsignedTinyInteger('monthly_day_of_week')->nullable()->comment('1=Senin, ..., 7=Minggu for pattern');
            $table->boolean('is_active')->default(true);
            $table->boolean('send_when_empty')->default(false)->comment('0: skip if 0 unpaid RFP, 1: send zero-balance report');
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'next_run_at'], 'idx_nsched_due_check');
        });

        // 4. Table notification_delivery_logs (Audit log & immutable recipient snapshot)
        Schema::create('notification_delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_setting_id')
                ->nullable()
                ->constrained('notification_settings')
                ->nullOnDelete();
            $table->string('module', 50);
            $table->string('notification_type', 50);
            $table->string('channel', 20)->default('email');
            $table->enum('trigger_type', ['manual', 'scheduled'])->default('manual');
            $table->foreignId('triggered_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('subject', 500);
            $table->json('recipients_to_snapshot')->comment('Array of [{"name":"...","email":"..."}]');
            $table->json('recipients_cc_snapshot')->nullable()->comment('Array of [{"name":"...","email":"..."}]');
            $table->json('attachment_meta')->nullable()->comment('Metadata [{"filename":"...","size_bytes":...,"hash":"..."}]');
            $table->decimal('total_outstanding_amount', 15, 2)->nullable();
            $table->unsignedInteger('unpaid_rfp_count')->nullable();
            $table->string('delivery_request_key', 255)->unique('uk_nlog_delivery_request_key');
            $table->enum('status', ['queued', 'processing', 'accepted_by_graph', 'skipped', 'failed'])->default('queued');
            $table->string('graph_status', 100)->nullable()->comment('Accepted by Graph 202, reconciled, etc.');
            $table->unsignedInteger('attempts')->default(0);
            $table->string('graph_message_id', 255)->nullable();
            $table->string('internet_message_id', 255)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['module', 'notification_type', 'created_at'], 'idx_nlog_module_type_created');
            $table->index('status', 'idx_nlog_status');
            $table->index('created_at', 'idx_nlog_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_delivery_logs');
        Schema::dropIfExists('notification_schedules');
        Schema::dropIfExists('notification_recipients');
        Schema::dropIfExists('notification_settings');
    }
};
