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
        Schema::table('invoices', function (Blueprint $table) {
            // Add unique constraint on (parent_invoice_id, cycle_number) to prevent duplicate recurring invoices
            // This is a second-layer protection against generating duplicate invoices
            $table->unique(['parent_invoice_id', 'cycle_number'], 'unique_parent_cycle');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('unique_parent_cycle');
        });
    }
};
