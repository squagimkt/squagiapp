<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Atualiza o ENUM de status em service_logos para incluir:
     * - waiting_payment: Serviço criado, aguardando fatura ser paga
     * - canceled: Serviço cancelado (automático ou manual)
     */
    public function up(): void
    {
        // Modificar coluna status para incluir novos valores
        DB::statement("
            ALTER TABLE service_logos 
            MODIFY COLUMN status 
            ENUM('pending', 'waiting_payment', 'in_progress', 'awaiting_review', 'rejected', 'completed', 'canceled') 
            DEFAULT 'pending'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Antes de remover os valores do ENUM, converter registros waiting_payment e canceled para pending
        DB::statement("UPDATE service_logos SET status = 'pending' WHERE status IN ('waiting_payment', 'canceled')");
        
        // Depois remover o ENUM original
        DB::statement("
            ALTER TABLE service_logos 
            MODIFY COLUMN status 
            ENUM('pending', 'in_progress', 'awaiting_review', 'rejected', 'completed') 
            DEFAULT 'pending'
        ");
    }
};
