<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Fix the invoice lead_id foreign key constraint
        // Change from nullOnDelete to cascadeOnDelete using raw SQL
        try {
            // Drop the old foreign key constraint first
            DB::statement('ALTER TABLE invoices DROP FOREIGN KEY invoices_lead_id_foreign');
        } catch (\Exception $e) {
            // Constraint may not exist or have a different name
            \Log::warning('Could not drop invoices_lead_id_foreign: ' . $e->getMessage());
        }

        // Re-create with cascadeOnDelete
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_lead_id_foreign 
            FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE');
    }

    public function down(): void
    {
        try {
            // Drop the cascade constraint
            DB::statement('ALTER TABLE invoices DROP FOREIGN KEY invoices_lead_id_foreign');
        } catch (\Exception $e) {
            \Log::warning('Could not drop invoices_lead_id_foreign in down: ' . $e->getMessage());
        }

        // Re-create with nullOnDelete
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoices_lead_id_foreign 
            FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE SET NULL');
    }
};
