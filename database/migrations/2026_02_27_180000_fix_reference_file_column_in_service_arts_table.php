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
            // Change reference_file from string (VARCHAR 255) to longText to accommodate JSON array of file paths
            $table->longText('reference_file')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_arts', function (Blueprint $table) {
            // Revert back to string
            $table->string('reference_file')->nullable()->change();
        });
    }
};
