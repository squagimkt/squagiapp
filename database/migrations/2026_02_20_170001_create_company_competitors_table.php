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
        Schema::create('company_competitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name'); // Nome do concorrente
            $table->string('site')->nullable(); // URL do site
            $table->string('instagram')->nullable(); // URL do Instagram
            $table->string('youtube')->nullable(); // URL do YouTube
            $table->string('tiktok')->nullable(); // URL do TikTok
            $table->timestamps();
            
            // Índices
            $table->index('company_id');
            $table->unique(['company_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_competitors');
    }
};
