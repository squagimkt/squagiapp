<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration:
     * 1. Removes the 'converted_to_customer' boolean flag
     * 2. Adds 'company_id' foreign key to track when lead is converted
     * 
     * Logic: When company_id is filled, the lead is now a customer and 
     * cannot have new estimates or invoices created
     */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Remove the converted_to_customer boolean flag
            if (Schema::hasColumn('leads', 'converted_to_customer')) {
                $table->dropColumn('converted_to_customer');
            }
        });

        Schema::table('leads', function (Blueprint $table) {
            // Add company_id foreign key
            // Only filled when lead is converted to customer
            if (!Schema::hasColumn('leads', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id');
                $table->foreign('company_id')
                    ->references('id')
                    ->on('companies')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');
                
                $table->index('company_id');
            }
        });

        // Update the existing index
        Schema::table('leads', function (Blueprint $table) {
            try {
                $table->dropIndex(['full_data_filled', 'converted_to_customer']);
            } catch (\Exception $e) {}
            
            // Add new index for company_id and full_data_filled
            try {
                $table->index(['company_id', 'full_data_filled']);
            } catch (\Exception $e) {}
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Remove company_id foreign key and column
            if (Schema::hasColumn('leads', 'company_id')) {
                try {
                    $table->dropForeign(['company_id']);
                } catch (\Exception $e) {}
                $table->dropColumn('company_id');
            }
        });

        Schema::table('leads', function (Blueprint $table) {
            // Drop new index
            try {
                $table->dropIndex(['company_id', 'full_data_filled']);
            } catch (\Exception $e) {}
            
            // Re-add old index
            if (!Schema::hasColumn('leads', 'converted_to_customer')) {
                $table->boolean('converted_to_customer')->default(false);
                try {
                    $table->index(['full_data_filled', 'converted_to_customer']);
                } catch (\Exception $e) {}
            }
        });
    }
};
