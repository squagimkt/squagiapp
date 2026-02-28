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
            // Tornar unit nullable e remover o default
            $table->enum('unit', ['pixels', 'inches', 'millimeters', 'centimeters', 'meters'])->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_arts', function (Blueprint $table) {
            // Reverter para o estado anterior
            $table->enum('unit', ['pixels', 'inches', 'millimeters', 'centimeters', 'meters'])->default('pixels')->change();
        });
    }
};
