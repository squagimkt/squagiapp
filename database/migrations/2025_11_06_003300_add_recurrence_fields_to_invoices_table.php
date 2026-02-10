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
        Schema::table('invoices', function (Blueprint $table) {
            // Adicionar apenas campos que não existem (defensivo)
            if (!Schema::hasColumn('invoices', 'total_cycles')) {
                $table->unsignedInteger('total_cycles')->nullable()->after('recurrence_period');
            }
            if (!Schema::hasColumn('invoices', 'is_recurring')) {
                $table->boolean('is_recurring')->default(false)->after('parent_invoice_id');
            }
            if (!Schema::hasColumn('invoices', 'cycle_number')) {
                $table->unsignedInteger('cycle_number')->nullable()->after('is_recurring');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumnIfExists('total_cycles');
            $table->dropColumnIfExists('is_recurring');
            $table->dropColumnIfExists('cycle_number');
        });
    }
            $table->dropColumn([
                'infinite_recurrence', 
                'recurrence_period', 
                'total_cycles',
                'is_recurring',
                'cycle_number'
            ]);
        });
    }
};
