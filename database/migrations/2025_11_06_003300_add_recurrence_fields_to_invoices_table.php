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
            $table->boolean('infinite_recurrence')->default(false)->after('collaborator_id');
            $table->string('recurrence_period', 50)->nullable()->after('infinite_recurrence');
            $table->unsignedInteger('total_cycles')->nullable()->after('recurrence_period');
            $table->foreignId('parent_invoice_id')->nullable()->constrained('invoices')->nullOnDelete()->after('total_cycles');
            $table->boolean('is_recurring')->default(false)->after('parent_invoice_id');
            $table->unsignedInteger('cycle_number')->nullable()->after('is_recurring');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_invoice_id');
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
