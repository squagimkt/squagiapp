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
        Schema::table('service_arts', function (Blueprint $table) {
            $table->dropColumn(['feed_file', 'story_file', 'custom_file']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_arts', function (Blueprint $table) {
            $table->string('feed_file')->nullable();
            $table->string('story_file')->nullable();
            $table->string('custom_file')->nullable();
        });
    }
};
