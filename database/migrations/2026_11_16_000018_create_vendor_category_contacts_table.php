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
        Schema::create('vendor_category_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->enum('service_category', ['flight', 'hotel', 'ground_transport', 'other']);
            $table->string('pic_name', 150)->nullable();
            $table->string('email_to', 255);
            $table->text('email_cc')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'service_category'], 'uk_vcc_vendor_category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_category_contacts');
    }
};
