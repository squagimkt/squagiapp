<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Add lead_id to allow invoices to be linked to leads
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['lead_id']);
            $table->dropColumn('lead_id');
        });
    }
};
