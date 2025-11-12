<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * This migration is no longer needed as we do everything in 
     * 2025_11_12_000002_migrate_asaas_data_from_invoices.php
     */
    public function up(): void
    {
        // Do nothing - data migration handles column removal
    }

    public function down(): void
    {
        // Do nothing - no changes made
    }
};
