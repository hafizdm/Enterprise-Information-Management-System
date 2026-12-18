<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('notification_settings', 'template_config')) {
                $table->json('template_config')->nullable()->after('description');
            }
            if (!Schema::hasColumn('notification_settings', 'threshold_config')) {
                $table->json('threshold_config')->nullable()->after('template_config');
            }
        });

        Schema::table('notification_schedules', function (Blueprint $table) {
            $table->string('frequency_type', 20)->default('weekly')->change();
        });

        Schema::table('notification_delivery_logs', function (Blueprint $table) {
            $table->string('trigger_type', 30)->default('manual')->change();

            if (!Schema::hasColumn('notification_delivery_logs', 'context_meta')) {
                $table->json('context_meta')->nullable()->after('attachment_meta');
            }
        });

        if (!Schema::hasTable('notification_threshold_states')) {
            Schema::create('notification_threshold_states', function (Blueprint $table) {
                $table->id();
                $table->foreignId('notification_setting_id')
                    ->constrained('notification_settings')
                    ->cascadeOnDelete();
                $table->string('subject_type', 100);
                $table->unsignedBigInteger('subject_id');
                $table->string('threshold_key', 60)->default('default');
                $table->boolean('is_breached')->default(false);
                $table->unsignedInteger('episode_number')->default(0);
                $table->timestamp('breached_at')->nullable();
                $table->timestamp('recovered_at')->nullable();
                $table->decimal('last_evaluated_value', 15, 2)->nullable();
                $table->foreignId('last_delivery_log_id')
                    ->nullable()
                    ->constrained('notification_delivery_logs')
                    ->nullOnDelete();
                $table->timestamps();

                $table->unique(
                    ['notification_setting_id', 'subject_type', 'subject_id', 'threshold_key'],
                    'uk_nthresh_setting_subj_key'
                );
                $table->index(['subject_type', 'subject_id'], 'idx_nthresh_subject');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_threshold_states');

        Schema::table('notification_delivery_logs', function (Blueprint $table) {
            if (Schema::hasColumn('notification_delivery_logs', 'context_meta')) {
                $table->dropColumn('context_meta');
            }
        });

        Schema::table('notification_settings', function (Blueprint $table) {
            $dropCols = [];
            if (Schema::hasColumn('notification_settings', 'threshold_config')) {
                $dropCols[] = 'threshold_config';
            }
            if (Schema::hasColumn('notification_settings', 'template_config')) {
                $dropCols[] = 'template_config';
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
