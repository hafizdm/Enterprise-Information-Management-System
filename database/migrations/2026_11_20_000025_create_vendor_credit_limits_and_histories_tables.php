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
        // 1. Table vendor_credit_limits (Single active credit limit per vendor)
        Schema::create('vendor_credit_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')
                ->unique('uk_vendor_credit_limits_vendor_id')
                ->constrained('vendors')
                ->cascadeOnDelete();
            $table->decimal('credit_limit', 15, 2)->default(0.00);
            $table->date('effective_date');
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index('effective_date', 'idx_vcl_effective_date');
        });

        // 2. Table vendor_credit_limit_histories (Audit trail of every limit change)
        Schema::create('vendor_credit_limit_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')
                ->constrained('vendors')
                ->cascadeOnDelete();
            $table->decimal('previous_limit', 15, 2)->default(0.00);
            $table->decimal('new_limit', 15, 2)->default(0.00);
            $table->date('effective_date');
            $table->text('reason');
            $table->foreignId('changed_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index('vendor_id', 'idx_vclh_vendor_id');
            $table->index('effective_date', 'idx_vclh_effective_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_credit_limit_histories');
        Schema::dropIfExists('vendor_credit_limits');
    }
};
