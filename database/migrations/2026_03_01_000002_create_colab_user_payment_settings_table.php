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
        Schema::create('colab_user_payment_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->decimal('logo_development', 10, 2)->default(0);
            $table->decimal('logo_vectorization', 10, 2)->default(0);
            $table->decimal('art_feed', 10, 2)->default(0);
            $table->decimal('art_story', 10, 2)->default(0);
            $table->decimal('art_feed_story', 10, 2)->default(0);
            $table->decimal('art_custom', 10, 2)->default(0);
            $table->timestamps();

            // Foreign key constraint
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            // Unique constraint to ensure one row per user
            $table->unique('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('colab_user_payment_settings');
    }
};
