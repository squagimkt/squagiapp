<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Altera a coluna 'status' para incluir os novos valores
        Schema::table('expenses', function (Blueprint $table) {
            // Adicione todos os valores ENUM que a tabela expenses deve aceitar
            $table->enum('status', ['pending', 'paid', 'canceled', 'refund', 'requested', 'waiting'])
                  ->default('pending')
                  ->change();
        });
    }

    public function down(): void
    {
        // Volta à definição anterior no rollback
        Schema::table('expenses', function (Blueprint $table) {
            $table->enum('status', ['pending', 'paid', 'canceled', 'refund'])
                  ->default('pending')
                  ->change();
        });
    }
};