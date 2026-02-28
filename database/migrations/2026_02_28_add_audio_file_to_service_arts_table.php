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
        Schema::table('service_arts', function (Blueprint $table) {
            // Adicionar coluna para armazenar o caminho do arquivo de áudio
            $table->string('audio_file')->nullable()->after('description_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_arts', function (Blueprint $table) {
            $table->dropColumn('audio_file');
        });
    }
};
