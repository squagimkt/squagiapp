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
        // Modify the status column to include 'expired' as a valid value
        Schema::table('estimates', function (Blueprint $table) {
            $table->string('status')->default('pending')->change();
            // The column remains a string to allow any status value
            // Validation will be done at the application level
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->string('status')->default('pending')->change();
        });
    }
};
