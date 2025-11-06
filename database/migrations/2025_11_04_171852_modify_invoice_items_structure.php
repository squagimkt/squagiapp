<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            // Remove colunas desnecessárias
            if (Schema::hasColumn('invoice_items', 'qty')) {
                $table->dropColumn('qty');
            }
            if (Schema::hasColumn('invoice_items', 'tax2_id')) {
                $table->dropColumn('tax2_id');
            }
            
            // Modifica tax_id para aceitar JSON (array de IDs)
            $table->json('tax_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->decimal('qty', 8, 2)->default(1);
            $table->unsignedBigInteger('tax2_id')->nullable();
            $table->unsignedBigInteger('tax_id')->nullable()->change();
        });
    }
};
