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
        // First, verify all existing status values are valid
        $validStatuses = ['pending', 'accepted', 'rejected', 'expired'];
        
        $invalidEstimates = DB::table('estimates')
            ->whereNotIn('status', $validStatuses)
            ->get();
        
        if ($invalidEstimates->isNotEmpty()) {
            $ids = $invalidEstimates->pluck('id')->toArray();
            $statuses = $invalidEstimates->pluck('status')->unique()->toArray();
            
            throw new \Exception(
                "Found estimates with invalid status values. " .
                "IDs: " . implode(', ', $ids) . ". " .
                "Invalid statuses: " . implode(', ', $statuses) . ". " .
                "Please fix these manually before proceeding."
            );
        }
        
        // If all are valid, add the constraint
        $driver = DB::connection()->getDriverName();
        
        if ($driver === 'mysql') {
            // Check if constraint already exists
            $constraintExists = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
                WHERE TABLE_NAME = 'estimates' 
                AND CONSTRAINT_NAME = 'check_status_values' 
                AND TABLE_SCHEMA = DATABASE()
            ");
            
            if (empty($constraintExists)) {
                DB::statement("
                    ALTER TABLE estimates 
                    ADD CONSTRAINT check_status_values 
                    CHECK (status IN ('pending', 'accepted', 'rejected', 'expired'))
                ");
            }
        } elseif ($driver === 'pgsql') {
            DB::statement("
                ALTER TABLE estimates 
                ADD CONSTRAINT check_status_values 
                CHECK (status IN ('pending', 'accepted', 'rejected', 'expired'))
            ");
        } elseif ($driver === 'sqlite') {
            // SQLite doesn't support traditional check constraints easily
            // We'll use triggers instead
            DB::statement("
                CREATE TRIGGER check_status_insert 
                BEFORE INSERT ON estimates 
                BEGIN 
                    SELECT CASE 
                        WHEN NEW.status NOT IN ('pending', 'accepted', 'rejected', 'expired') 
                        THEN RAISE(ABORT, 'Invalid status value') 
                    END; 
                END
            ");
            DB::statement("
                CREATE TRIGGER check_status_update 
                BEFORE UPDATE ON estimates 
                BEGIN 
                    SELECT CASE 
                        WHEN NEW.status NOT IN ('pending', 'accepted', 'rejected', 'expired') 
                        THEN RAISE(ABORT, 'Invalid status value') 
                    END; 
                END
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        
        if ($driver === 'mysql' || $driver === 'pgsql') {
            DB::statement("ALTER TABLE estimates DROP CONSTRAINT IF EXISTS check_status_values");
        } elseif ($driver === 'sqlite') {
            DB::statement("DROP TRIGGER IF EXISTS check_status_insert");
            DB::statement("DROP TRIGGER IF EXISTS check_status_update");
        }
    }
};
