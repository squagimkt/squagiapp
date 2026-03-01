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
        Schema::table('service_art_files', function (Blueprint $table) {
            $table->enum('type', ['feed', 'story', 'feed_story', 'custom'])->nullable()->after('type_file');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_art_files', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
