<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add constraint to ensure at least one of company_id or lead_id is not null
        // This prevents invoices from being created without a customer (company) or prospect (lead)
        Schema::table('invoices', function (Blueprint $table) {
            // MySQL CHECK constraint: at least one must be NOT NULL
            DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_must_have_company_or_lead CHECK (company_id IS NOT NULL OR lead_id IS NOT NULL)');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Drop the constraint
            try {
                DB::statement('ALTER TABLE invoices DROP CONSTRAINT invoices_must_have_company_or_lead');
            } catch (\Exception $e) {
                // Constraint may not exist or database doesn't support named constraints
                // Try alternative approach
                try {
                    DB::statement('ALTER TABLE invoices DROP CHECK invoices_must_have_company_or_lead');
                } catch (\Exception $e) {}
            }
        });
    }
};
