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
        Schema::table('expenses', function (Blueprint $table) {
            $table->decimal('discount_amount', 10, 2)->nullable()->after('value')->comment('Valor do desconto');
            $table->decimal('fine_amount', 10, 2)->nullable()->after('discount_amount')->comment('Valor exato da multa ou juros');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn(['discount_amount', 'fine_amount']);
        });
    }
};
