<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            // Parent category (nullable). Self-referential FK to allow subcategorias.
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('expense_categories')
                ->nullOnDelete();

            // Optional description
            $table->text('description')->nullable();

            // (optional) index for faster lookups by parent
            $table->index('category_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_categories');
    }
};