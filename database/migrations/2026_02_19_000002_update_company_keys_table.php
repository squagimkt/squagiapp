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
        Schema::table('company_keys', function (Blueprint $table) {
            // Alterar a coluna 'type' para remover 'custom' e mudar 'name' para nullable
            // Change type enum to remove 'custom'
            $table->enum('type', ['simple', 'ftps', 'ssh', 'smtp', 'api', 'database'])->change();
            
            // Make name nullable since it will be auto-generated
            $table->string('name', 255)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_keys', function (Blueprint $table) {
            $table->enum('type', ['simple', 'ftps', 'ssh', 'smtp', 'api', 'database', 'custom'])->change();
            $table->string('name', 255)->change();
        });
    }
};
