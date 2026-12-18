<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('actor_name', 255)->nullable();
            $table->string('actor_role', 150)->nullable();
            $table->string('module', 50);
            $table->string('feature', 100);
            $table->string('action', 60);
            $table->text('description')->nullable();
            $table->string('subject_type', 150)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('status', 30)->default('success');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('correlation_id', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at', 'idx_sal_created_at');
            $table->index('module', 'idx_sal_module');
            $table->index('action', 'idx_sal_action');
            $table->index('status', 'idx_sal_status');
            $table->index(['subject_type', 'subject_id'], 'idx_sal_subject');
            $table->index('correlation_id', 'idx_sal_correlation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_activity_logs');
    }
};
