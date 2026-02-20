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
        Schema::create('company_colors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name')->nullable(); // Nome opcional para a cor (ex: "Primária", "Secundária")
            $table->string('color_code'); // Código HEX da cor (ex: #FF1493)
            $table->text('description')->nullable();
            $table->integer('order')->default(0); // Para ordenação
            $table->timestamps();
            
            // Índices
            $table->index('company_id');
            $table->unique(['company_id', 'color_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_colors');
    }
};
