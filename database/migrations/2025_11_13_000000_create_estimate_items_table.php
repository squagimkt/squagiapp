<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estimate_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estimate_id')->constrained('estimates')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('unit', 15, 2)->default(1);
            $table->decimal('value', 15, 2)->default(0);
            $table->unsignedBigInteger('tax_id')->nullable();
            $table->unsignedBigInteger('tax2_id')->nullable();
            $table->integer('item_order')->default(0);
            $table->timestamps();

            $table->index('estimate_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimate_items');
    }
};
