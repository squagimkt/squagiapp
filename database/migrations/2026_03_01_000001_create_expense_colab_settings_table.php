<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_colab_settings', function (Blueprint $table) {
            $table->id();
            
            // Logo - Desenvolvimento e Vetorização
            $table->decimal('logo_development', 10, 2)->default(0)->comment('Preço logo desenvolvimento');
            $table->decimal('logo_vectorization', 10, 2)->default(0)->comment('Preço logo vetorização');
            
            // Art - Feed, Story, Feed+Story, Custom
            $table->decimal('art_feed', 10, 2)->default(0)->comment('Preço arte feed');
            $table->decimal('art_story', 10, 2)->default(0)->comment('Preço arte story');
            $table->decimal('art_feed_story', 10, 2)->default(0)->comment('Preço arte feed + story');
            $table->decimal('art_custom', 10, 2)->default(0)->comment('Preço arte custom');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_colab_settings');
    }
};
