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
        Schema::create('service_logos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->unique()->constrained('services')->onDelete('cascade');
            $table->enum('status', ['pending', 'in_progress', 'awaiting_review', 'rejected', 'completed']);
            $table->enum('priority', ['low', 'medium', 'high', 'urgent']);
            
            // Company Information
            $table->text('logo_elements')->nullable();
            $table->text('products_description')->nullable();
            $table->text('long_term_goals')->nullable();
            $table->text('logo_reason')->nullable();
            $table->text('desired_feelings')->nullable();
            
            // Competition Analysis
            $table->text('main_competitors')->nullable();
            $table->text('competitors_differentials')->nullable();
            $table->text('target_audience')->nullable();
            
            // Design Preferences
            $table->text('preferred_style')->nullable();
            $table->text('preferred_colors')->nullable();
            $table->text('colors_to_avoid')->nullable();
            
            // References & Inspiration
            $table->text('inspiring_logos')->nullable();
            $table->text('inspiring_logos_observations')->nullable();
            $table->text('typography_style')->nullable();
            $table->string('reference_file_path')->nullable();
            
            $table->timestamps();
            $table->index('service_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_logos');
    }
};
