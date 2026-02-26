<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adiciona coluna service_id em invoices para vincular a serviços.
     * Invoice sabe qual Service está vinculado.
     * Apenas faturas 50/50 terão esta coluna preenchida.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Adiciona coluna service_id para vincular fatura a serviço
            $table->foreignId('service_id')
                ->nullable()
                ->after('parent_invoice_id')
                ->constrained('services')
                ->nullOnDelete();

            // Index para queries rápidas
            $table->index('service_id');

            // Unique constraint: apenas um serviço pode estar vinculado a uma fatura
            // (garante relação 1:1)
            $table->unique('service_id', 'uk_invoice_service');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('uk_invoice_service');
            $table->dropForeign(['service_id']);
            $table->dropIndex('invoices_service_id_index');
            $table->dropColumn('service_id');
        });
    }
};
