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
        Schema::table('service_art_files', function (Blueprint $table) {
            // Muda de TEXT para LONGTEXT - suporta até 4GB de dados
            // Suficiente para JSON com 100+ imagens
            $table->longText('file')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_art_files', function (Blueprint $table) {
            // Voltar para TEXT se necessário
            $table->text('file')->change();
        });
    }
};
