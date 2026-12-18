<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambahkan 'partially_issued' pada enum status di travel_bookings
        // Driver check: jika MySQL, gunakan alter table enum; jika SQLite (e.g. testing), sesuaikan atau lewati raw modify
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `travel_bookings` MODIFY COLUMN `status` ENUM('confirmed', 'partially_issued', 'ticket_issued', 'verified', 'completed', 'cancelled') NOT NULL DEFAULT 'confirmed'");
        }

        // 2. Buat tabel travel_order_sequences
        Schema::create('travel_order_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('year_month', 6); // Format: YYYYMM (e.g., '202611')
            $table->unsignedInteger('next_sequence')->default(1);
            $table->timestamps();

            $table->unique('year_month', 'uk_tos_year_month');
        });

        // 3. Buat tabel travel_orders
        Schema::create('travel_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50); // Format: ORD-YYYYMM-XXXX
            $table->unsignedBigInteger('travel_booking_service_id');
            $table->unsignedBigInteger('travel_booking_id');
            $table->unsignedBigInteger('travel_request_id');
            $table->unsignedBigInteger('vendor_id');
            $table->unsignedBigInteger('travel_ticket_id')->nullable(); // Pointer ke tiket terverifikasi aktif
            $table->enum('service_category', ['flight', 'hotel', 'ground_transport', 'other']);
            $table->string('service_type', 50);
            $table->string('service_name', 255);
            $table->string('trip_segment', 20)->nullable();
            $table->decimal('amount', 15, 2)->default(0.00);
            $table->string('cost_center', 100)->nullable();
            $table->string('rfp_number', 100)->nullable();
            $table->string('invoice_number', 100)->nullable();
            $table->string('invoice_file_path', 500)->nullable();
            $table->string('invoice_file_name', 255)->nullable();
            $table->enum('status', ['draft', 'ready_for_finance', 'submitted_to_finance', 'received_by_finance'])->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->boolean('is_correction_pending')->default(false);
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->foreign('travel_booking_service_id', 'fk_to_booking_service')
                ->references('id')->on('travel_booking_services')
                ->onDelete('restrict');

            $table->foreign('travel_booking_id', 'fk_to_travel_booking')
                ->references('id')->on('travel_bookings')
                ->onDelete('restrict');

            $table->foreign('travel_request_id', 'fk_to_travel_request')
                ->references('id')->on('travel_requests')
                ->onDelete('restrict');

            $table->foreign('vendor_id', 'fk_to_vendor')
                ->references('id')->on('vendors')
                ->onDelete('restrict');

            $table->foreign('travel_ticket_id', 'fk_to_ticket')
                ->references('id')->on('travel_tickets')
                ->onDelete('set null');

            $table->foreign('submitted_by', 'fk_to_submitted_by')
                ->references('id')->on('users')
                ->onDelete('set null');

            $table->foreign('received_by', 'fk_to_received_by')
                ->references('id')->on('users')
                ->onDelete('set null');

            $table->unique('order_number', 'uk_to_order_number');
            $table->unique('travel_booking_service_id', 'uk_to_booking_service');

            $table->index('status', 'idx_to_status');
            $table->index('travel_request_id', 'idx_to_travel_request');
            $table->index('service_category', 'idx_to_category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('travel_orders');
        Schema::dropIfExists('travel_order_sequences');

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `travel_bookings` MODIFY COLUMN `status` ENUM('confirmed', 'ticket_issued', 'verified', 'completed', 'cancelled') NOT NULL DEFAULT 'confirmed'");
        }
    }
};
