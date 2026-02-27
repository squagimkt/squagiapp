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
        Schema::create('service_arts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->onDelete('cascade');
            $table->string('title')->nullable();
            $table->enum('unit', ['pixels', 'inches', 'millimeters', 'centimeters', 'meters'])->default('pixels');
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->longText('description')->nullable();
            $table->enum('description_type', ['text', 'audio'])->default('text');
            $table->string('description_feed')->nullable(); // path para arquivo de feed
            $table->string('reference_file')->nullable(); // pode ser JSON array de caminhos
            $table->string('feed_file')->nullable();
            $table->string('story_file')->nullable();
            $table->string('custom_file')->nullable();
            $table->enum('type', ['feed', 'story', 'feed_story', 'custom'])->default('feed');
            $table->enum('status', ['pending', 'in_progress', 'awaiting_review', 'rejected', 'completed', 'canceled', 'waiting_payment'])->default('pending');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->timestamps();
            
            // Índices
            $table->index('service_id');
            $table->index('status');
            $table->index('priority');
            $table->index('type');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_arts');
    }
};
