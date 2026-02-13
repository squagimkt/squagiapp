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
            if (Schema::hasColumn('invoices', 'lead_id')) {
                try {
                    $table->dropForeign(['lead_id']);
                } catch (\Exception $e) {}
                $table->dropColumn('lead_id');
            }
        });
    }
};
