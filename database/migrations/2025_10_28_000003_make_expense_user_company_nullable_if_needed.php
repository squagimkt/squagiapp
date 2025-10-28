<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Make user_id and company_id nullable in case the table was created with NOT NULL
        DB::statement('ALTER TABLE expenses MODIFY user_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE expenses MODIFY company_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        // Revert to NOT NULL only if you are sure; keeping as no-op to avoid breaking existing rows
        // DB::statement("ALTER TABLE expenses MODIFY user_id BIGINT UNSIGNED NOT NULL");
        // DB::statement("ALTER TABLE expenses MODIFY company_id BIGINT UNSIGNED NOT NULL");
    }
};
