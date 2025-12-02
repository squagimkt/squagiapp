<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Map existing English statuses to Portuguese equivalents
            // Drop existing CHECK constraint if present before updating values
            $driver = DB::connection()->getDriverName();
            if ($driver === 'mysql') {
                $exists = DB::select("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_NAME = 'estimates' AND CONSTRAINT_NAME = 'check_status_values' AND TABLE_SCHEMA = DATABASE()");
                if (!empty($exists)) {
                    DB::statement("ALTER TABLE estimates DROP CONSTRAINT IF EXISTS check_status_values");
                }
            } elseif ($driver === 'pgsql') {
                DB::statement("ALTER TABLE estimates DROP CONSTRAINT IF EXISTS check_status_values");
            } elseif ($driver === 'sqlite') {
                DB::statement("DROP TRIGGER IF EXISTS check_status_insert");
                DB::statement("DROP TRIGGER IF EXISTS check_status_update");
            }

            // Now map existing English statuses to Portuguese equivalents
            DB::statement("UPDATE estimates SET status = CASE
                WHEN status = 'pending' THEN 'pendente'
                WHEN status = 'accepted' THEN 'aceito'
                WHEN status = 'rejected' THEN 'recusado'
                WHEN status = 'expired' THEN 'expirado'
                ELSE status END");

            // Add new constraint with Portuguese values
            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE estimates ADD CONSTRAINT check_status_values CHECK (status IN ('pendente','aceito','recusado','expirado'))");
                // Also update default to Portuguese
                DB::statement("ALTER TABLE estimates MODIFY status VARCHAR(255) DEFAULT 'pendente'");
            } elseif ($driver === 'pgsql') {
                DB::statement("ALTER TABLE estimates ADD CONSTRAINT check_status_values CHECK (status IN ('pendente','aceito','recusado','expirado'))");
                DB::statement("ALTER TABLE estimates ALTER COLUMN status SET DEFAULT 'pendente'");
            } elseif ($driver === 'sqlite') {
                // For sqlite, create triggers to enforce values
                DB::statement("CREATE TRIGGER IF NOT EXISTS check_status_insert BEFORE INSERT ON estimates BEGIN SELECT CASE WHEN NEW.status NOT IN ('pendente','aceito','recusado','expirado') THEN RAISE(ABORT, 'Invalid status value') END; END");
                DB::statement("CREATE TRIGGER IF NOT EXISTS check_status_update BEFORE UPDATE ON estimates BEGIN SELECT CASE WHEN NEW.status NOT IN ('pendente','aceito','recusado','expirado') THEN RAISE(ABORT, 'Invalid status value') END; END");
            }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        DB::beginTransaction();
        try {
            // Revert statuses back to English
            DB::statement("UPDATE estimates SET status = CASE
                WHEN status = 'pendente' THEN 'pending'
                WHEN status = 'aceito' THEN 'accepted'
                WHEN status = 'recusado' THEN 'rejected'
                WHEN status = 'expirado' THEN 'expired'
                ELSE status END");

            if ($driver === 'mysql') {
                // Drop Portuguese check and add English one
                $exists = DB::select("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_NAME = 'estimates' AND CONSTRAINT_NAME = 'check_status_values' AND TABLE_SCHEMA = DATABASE()");
                if (!empty($exists)) {
                    DB::statement("ALTER TABLE estimates DROP CHECK check_status_values");
                }
                DB::statement("ALTER TABLE estimates ADD CONSTRAINT check_status_values CHECK (status IN ('pending','accepted','rejected','expired'))");
            } elseif ($driver === 'pgsql') {
                DB::statement("ALTER TABLE estimates DROP CONSTRAINT IF EXISTS check_status_values");
                DB::statement("ALTER TABLE estimates ADD CONSTRAINT check_status_values CHECK (status IN ('pending','accepted','rejected','expired'))");
            } elseif ($driver === 'sqlite') {
                DB::statement("DROP TRIGGER IF EXISTS check_status_insert");
                DB::statement("DROP TRIGGER IF EXISTS check_status_update");
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
};
