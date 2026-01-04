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
            // Adiciona idempotency_key para evitar duplicação
            $table->string('idempotency_key')->nullable()->unique()->after('id');
            $table->timestamp('idempotency_lock_at')->nullable()->after('idempotency_key');
            
            // Índice para melhor performance em buscas
            $table->index('idempotency_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropIndex(['idempotency_key']);
            $table->dropColumn('idempotency_key');
            $table->dropColumn('idempotency_lock_at');
        });
    }
};
