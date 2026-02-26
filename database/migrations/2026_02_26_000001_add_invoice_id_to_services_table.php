<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adiciona coluna invoice_id em services para vincular a faturas 50/50.
     * Service sabe qual Invoice está vinculado.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            // Adiciona coluna invoice_id para vincular serviço a fatura
            $table->foreignId('invoice_id')
                ->nullable()
                ->after('user_id')
                ->constrained('invoices')
                ->nullOnDelete();

            // Index para queries rápidas
            $table->index('invoice_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropForeign(['invoice_id']);
            $table->dropIndex('services_invoice_id_index');
            $table->dropColumn('invoice_id');
        });
    }
};
