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
        Schema::table('service_logos', function (Blueprint $table) {
            $table->boolean('replace_company_logos')->default(false)->comment('Whether to replace company logo files when approved');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_logos', function (Blueprint $table) {
            $table->dropColumn('replace_company_logos');
        });
    }
};
