<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asaas', function (Blueprint $table) {
            // Make company_id nullable since invoices can be for leads only
            $table->foreignId('company_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('asaas', function (Blueprint $table) {
            // Revert to NOT NULL
            $table->foreignId('company_id')->nullable(false)->change();
        });
    }
};
