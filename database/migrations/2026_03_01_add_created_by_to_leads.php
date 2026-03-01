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
        Schema::table('leads', function (Blueprint $table) {
            // Adicionar coluna created_by como foreign key nullable
            $table->unsignedBigInteger('created_by')->nullable()->after('updated_at');
            
            // Criar constraint de foreign key
            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Remover a constraint de foreign key
            $table->dropForeignIdFor('created_by', column: 'created_by');
            
            // Remover a coluna
            $table->dropColumn('created_by');
        });
    }
};
