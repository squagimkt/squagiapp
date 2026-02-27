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
        Schema::create('service_art_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_art_id')->constrained('service_arts')->onDelete('cascade');
            $table->string('file')->nullable();
            $table->string('type_file', 50)->default('png'); // PDF, CRD, AI, PNG, JPG, etc
            $table->timestamps();

            // Index for faster queries
            $table->index('service_art_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_art_files');
    }
};
