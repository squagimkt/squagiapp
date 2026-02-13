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
            // Adicionar campos de recorrência se não existirem
            if (!Schema::hasColumn('invoices', 'infinite_recurrence')) {
                $table->boolean('infinite_recurrence')->default(false)->after('status');
            }
            if (!Schema::hasColumn('invoices', 'recurrence_period')) {
                $table->string('recurrence_period')->nullable()->after('infinite_recurrence')->comment('daily, weekly, monthly, quarterly, yearly');
            }
            if (!Schema::hasColumn('invoices', 'parent_invoice_id')) {
                $table->foreignId('parent_invoice_id')->nullable()->constrained('invoices')->nullOnDelete()->after('recurrence_period');
            }
            
            // Adicionar índices
            if (!Schema::hasIndex('invoices', 'invoices_infinite_recurrence_index')) {
                $table->index('infinite_recurrence');
            }
            if (!Schema::hasIndex('invoices', 'invoices_parent_invoice_id_index')) {
                $table->index('parent_invoice_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'infinite_recurrence')) {
                $table->dropColumn('infinite_recurrence');
            }
            if (Schema::hasColumn('invoices', 'recurrence_period')) {
                $table->dropColumn('recurrence_period');
            }
            if (Schema::hasColumn('invoices', 'parent_invoice_id')) {
                try {
                    $table->dropForeign(['parent_invoice_id']);
                } catch (\Exception $e) {}
                $table->dropColumn('parent_invoice_id');
            }
        });
    }
};
