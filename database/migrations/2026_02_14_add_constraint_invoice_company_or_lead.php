<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Ensure lead_id column exists in invoices table first
        if (!Schema::hasColumn('invoices', 'lead_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->foreignId('lead_id')
                    ->nullable()
                    ->constrained('leads')
                    ->cascadeOnDelete();
            });
        }

        // Add validation check constraint to ensure at least one of company_id or lead_id is not null
        // This prevents invoices from being created without a customer (company) or prospect (lead)
        try {
            DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_must_have_company_or_lead 
                CHECK (company_id IS NOT NULL OR lead_id IS NOT NULL)');
        } catch (\Exception $e) {
            // If CHECK constraint not supported or already exists, log but don't fail
            \Log::warning('Could not add CHECK constraint: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        // Drop the CHECK constraint
        try {
            DB::statement('ALTER TABLE invoices DROP CONSTRAINT invoices_must_have_company_or_lead');
        } catch (\Exception $e) {
            // Constraint may not exist or may have different name depending on MySQL version
            try {
                DB::statement('ALTER TABLE invoices DROP CHECK invoices_must_have_company_or_lead');
            } catch (\Exception $e) {
                // Ignore - constraint may not exist
            }
        }

        // Drop lead_id column if it was added by this migration
        // Don't drop it if it was added by a separate migration
        // This is intentionally commented out to avoid accidental data loss
        // if (Schema::hasColumn('invoices', 'lead_id')) {
        //     Schema::table('invoices', function (Blueprint $table) {
        //         $table->dropForeign(['lead_id']);
        //         $table->dropColumn('lead_id');
        //     });
        // }
    }
};
