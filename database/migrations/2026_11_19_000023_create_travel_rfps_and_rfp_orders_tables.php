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
        // 1. Table travel_rfps
        Schema::create('travel_rfps', function (Blueprint $table) {
            $table->id();
            $table->string('rfp_number', 100)->unique();
            $table->date('rfp_date');
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->string('invoice_number', 100);
            $table->string('invoice_file_path', 500)->nullable();
            $table->string('invoice_file_name', 255)->nullable();
            $table->decimal('total_dpp', 15, 2)->default(0.00);
            $table->decimal('vat_rate', 8, 4)->default(0.0000);
            $table->decimal('vat_amount', 15, 2)->default(0.00);
            $table->decimal('total_expenses', 15, 2)->default(0.00);
            $table->json('tax_config_snapshot')->nullable();
            $table->enum('status', ['unpaid', 'paid', 'cancelled'])->default('unpaid');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('vendor_id', 'idx_rfp_vendor');
            $table->index('status', 'idx_rfp_status');
            $table->index('rfp_date', 'idx_rfp_date');
        });

        // 2. Table travel_rfp_orders (pivot with UNIQUE constraint on travel_order_id)
        Schema::create('travel_rfp_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('travel_rfp_id')->constrained('travel_rfps')->cascadeOnDelete();
            $table->foreignId('travel_order_id')->unique('uk_rfp_order_order_id')->constrained('travel_orders')->restrictOnDelete();
            $table->decimal('dpp_amount', 15, 2)->default(0.00);
            $table->timestamps();

            $table->index('travel_rfp_id', 'idx_rfp_orders_rfp');
        });

        // 3. Add travel_rfp_id to travel_orders table
        Schema::table('travel_orders', function (Blueprint $table) {
            $table->foreignId('travel_rfp_id')
                ->nullable()
                ->after('vendor_id')
                ->constrained('travel_rfps')
                ->nullOnDelete();

            $table->index('travel_rfp_id', 'idx_to_rfp_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_orders', function (Blueprint $table) {
            $table->dropForeign(['travel_rfp_id']);
            $table->dropColumn('travel_rfp_id');
        });

        Schema::dropIfExists('travel_rfp_orders');
        Schema::dropIfExists('travel_rfps');
    }
};
