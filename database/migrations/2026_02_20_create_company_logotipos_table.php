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
        Schema::create('company_logotipos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            
            // Favicon - PNG, JPEG, JPG, WEBP, SVG
            $table->string('favicon')->nullable()->comment('Favicon (PNG, JPEG, JPG, WEBP, SVG - 512x512px)');
            
            // Logos colorida, branca, preto_branco - PNG, JPEG, JPG, WEBP
            $table->string('colorida')->nullable()->comment('Logo colorida (PNG, JPEG, JPG, WEBP)');
            $table->string('branca')->nullable()->comment('Logo branca (PNG, JPEG, JPG, WEBP)');
            $table->string('preto_branco')->nullable()->comment('Logo preto e branco (PNG, JPEG, JPG, WEBP)');
            
            // Identidade de logo - PDF, PNG, JPEG, JPG, WEBP
            $table->string('identidade_logo')->nullable()->comment('Identidade de logo (PDF, PNG, JPEG, JPG, WEBP)');
            
            // Vetorizada - PDF
            $table->string('vetorizada')->nullable()->comment('Logo vetorizada (PDF)');
            
            // Arquivo logo - CDR, PSD, AI
            $table->string('arquivo_logo')->nullable()->comment('Arquivo de logo (CDR, PSD, AI)');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_logotipos');
    }
};
