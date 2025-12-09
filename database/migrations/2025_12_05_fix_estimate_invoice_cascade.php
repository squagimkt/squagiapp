<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fix the cascade behavior for estimate-invoice relationship.
     * When invoice is deleted, just set estimate.invoice_id to null instead of cascading delete.
     */
    public function up(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            // Drop the old foreign key constraint on invoice_id (keeps the column)
            // $table->dropForeign(['invoice_id']);
        });

        Schema::table('estimates', function (Blueprint $table) {
            // // Re-add with SET NULL instead of cascade delete
            // $table->foreignId('invoice_id')
            //     ->nullable()
            //     ->constrained('invoices')
            //     ->onDelete('set null');
            $table->foreign('invoice_id')
                ->references('id')
                ->on('invoices')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->dropForeign(['invoice_id']);
        });

        Schema::table('estimates', function (Blueprint $table) {
            $table->foreignId('invoice_id')
                ->nullable()
                ->constrained('invoices')
                ->cascadeOnDelete();
        });
    }
};
