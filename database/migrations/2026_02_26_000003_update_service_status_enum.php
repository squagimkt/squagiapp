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
     * Atualiza o ENUM de status em services para incluir:
     * - waiting_payment: Serviço criado, aguardando fatura ser paga
     * - canceled: Serviço cancelado (automático ou manual)
     * 
     * Ordem lógica: waiting_payment → pending → accepted → in_progress → completed → canceled
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE services 
            MODIFY COLUMN status 
            ENUM('waiting_payment', 'pending', 'accepted', 'in_progress', 'completed', 'canceled') 
            DEFAULT 'pending'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Antes de remover os valores do ENUM, converter registros waiting_payment e canceled para pending
        DB::statement("UPDATE services SET status = 'pending' WHERE status IN ('waiting_payment', 'canceled')");
        
        // Depois remover o ENUM original
        DB::statement("
            ALTER TABLE services 
            MODIFY COLUMN status 
            ENUM('pending', 'accepted', 'in_progress', 'completed') 
            DEFAULT 'pending'
        ");
    }
};
