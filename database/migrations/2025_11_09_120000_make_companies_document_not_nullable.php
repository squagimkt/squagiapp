<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * This migration will enforce NOT NULL on companies.document but only after
     * verifying there are no NULL/invalid values. If invalid rows are found the
     * migration will abort with a clear message listing a sample of affected ids.
     */
    public function up()
    {
        // Find companies with null or invalid document (not 11 or 14 digits)
        $bad = DB::table('companies')
            ->whereNull('document')
            ->orWhereRaw("NOT (document REGEXP '^[0-9]{11}$' OR document REGEXP '^[0-9]{14}$')")
            ->limit(10)
            ->pluck('id')
            ->toArray();

        if (!empty($bad)) {
            $ids = implode(', ', $bad);
            throw new \RuntimeException("Cannot make companies.document NOT NULL: found records with null/invalid document (sample ids: {$ids}). Please fix or remove them before running this migration.");
        }

        // Apply DB-specific alter statements
        $driver = DB::getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE `companies` MODIFY `document` VARCHAR(20) NOT NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE companies ALTER COLUMN document SET NOT NULL');
        } elseif ($driver === 'sqlite') {
            // SQLite does not support altering column nullability easily. Ask user to run manual steps.
            throw new \RuntimeException('SQLite detected: please migrate companies.document to NOT NULL manually by recreating the table or using a tool; this migration cannot do it automatically on SQLite.');
        } else {
            throw new \RuntimeException("Unsupported DB driver: {$driver}. Please alter companies.document to NOT NULL manually.");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        $driver = DB::getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE `companies` MODIFY `document` VARCHAR(20) NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE companies ALTER COLUMN document DROP NOT NULL');
        } elseif ($driver === 'sqlite') {
            throw new \RuntimeException('SQLite detected: manual revert required to make document nullable again.');
        } else {
            throw new \RuntimeException("Unsupported DB driver: {$driver}. Please alter companies.document to NULL manually.");
        }
    }
};
