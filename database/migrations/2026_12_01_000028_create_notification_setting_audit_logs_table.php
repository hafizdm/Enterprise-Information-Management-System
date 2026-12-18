<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_setting_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_setting_id')
                ->nullable()
                ->constrained('notification_settings')
                ->nullOnDelete();
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('action', 60);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['notification_setting_id', 'created_at'], 'idx_nsal_setting_created');
            $table->index('actor_id', 'idx_nsal_actor');
            $table->index('action', 'idx_nsal_action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_setting_audit_logs');
    }
};
