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
    // public function up(): void
    // {
    //     Schema::table('estimates', function (Blueprint $table) {
    //         // Drop the old foreign key constraint on invoice_id (keeps the column)
    //         // $table->dropForeign(['invoice_id']);
    //     });

    //     Schema::table('estimates', function (Blueprint $table) {
    //         // // Re-add with SET NULL instead of cascade delete
    //         // $table->foreignId('invoice_id')
    //         //     ->nullable()
    //         //     ->constrained('invoices')
    //         //     ->onDelete('set null');
    //         $table->foreign('invoice_id')
    //             ->references('id')
    //             ->on('invoices')
    //             ->onDelete('set null');
    //     });
    // }
    public function up(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            // ➡️ PASSO 1: REMOVER A FK EXISTENTE (CRUCIAL PARA O ERRO 121/1005)
            // Tenta remover a chave pelo nome que está causando conflito:
            if (Schema::hasColumn('estimates', 'invoice_id')) {
                try {
                    // Tenta remover a chave estrangeira pelo nome da coluna ou pelo nome explícito
                    $table->dropForeign(['invoice_id']); 
                } catch (\Exception $e) {
                    // Se falhar, tenta pelo nome explícito
                    try {
                        $table->dropForeign('estimates_invoice_id_foreign');
                    } catch (\Exception $e2) {}
                }

                // ➡️ PASSO 2: ADICIONAR A FK CORRETA
                // Recria a chave estrangeira com a ação onDelete correta
                $table->foreign('invoice_id')->references('id')->on('invoices')->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            try {
                $table->dropForeign(['invoice_id']);
            } catch (\Exception $e) {
                // Foreign key might not exist
            }
        });

        Schema::table('estimates', function (Blueprint $table) {
            if (Schema::hasColumn('estimates', 'invoice_id')) {
                $table->foreignId('invoice_id')
                    ->nullable()
                    ->constrained('invoices')
                    ->cascadeOnDelete();
            }
        });
    }
};
