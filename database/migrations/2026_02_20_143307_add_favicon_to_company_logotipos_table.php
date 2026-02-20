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
        Schema::table('company_logotipos', function (Blueprint $table) {
            $table->string('favicon')->nullable()->after('company_id')->comment('Favicon (PNG, JPEG, JPG, WEBP, SVG - 512x512px)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_logotipos', function (Blueprint $table) {
            $table->dropColumn('favicon');
        });
    }
};
