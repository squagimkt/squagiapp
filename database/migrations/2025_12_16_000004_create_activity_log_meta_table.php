<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log_metas', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('activity_log_id')->constrained('activity_logs')->onDelete('cascade');
            
            $table->string('key', 255);
            $table->longText('value')->nullable();
            
            // Índices
            $table->index('activity_log_id');
            $table->index('key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log_metas');
    }
};
