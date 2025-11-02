<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * This creates a DB trigger that prevents updates to the `role` column in `users`.
     */
    public function up(): void
    {
        // Note: DB::unprepared will run raw SQL. Some MySQL installations accept this
        // without explicit DELIMITER changes when used via the PHP driver.
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER users_role_immutable
            BEFORE UPDATE ON `users`
            FOR EACH ROW
            BEGIN
                -- If role changed, raise an error to prevent updates
                IF OLD.role IS NOT NULL AND OLD.role <> NEW.role THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot change user role';
                END IF;
            END;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS users_role_immutable;');
    }
};
