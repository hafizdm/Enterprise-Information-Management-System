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
        Schema::table('travel_rfps', function (Blueprint $table) {
            if (!Schema::hasColumn('travel_rfps', 'due_date')) {
                $table->date('due_date')->nullable()->after('rfp_date');
                $table->index('due_date', 'idx_rfp_due_date');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('travel_rfps', function (Blueprint $table) {
            if (Schema::hasColumn('travel_rfps', 'due_date')) {
                $table->dropIndex('idx_rfp_due_date');
                $table->dropColumn('due_date');
            }
        });
    }
};
