<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log_changes', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('activity_log_id')->constrained('activity_logs')->onDelete('cascade');
            
            $table->string('field_name', 255);
            $table->longText('old_value')->nullable();
            $table->longText('new_value')->nullable();
            
            // Índices
            $table->index('activity_log_id');
            $table->index('field_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log_changes');
    }
};
