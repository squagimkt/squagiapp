<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private $driver;

    /**
     * Run the migrations.
     * 
     * Converts all status values from Portuguese to English across:
     * - expenses table (pendente, pago, cancelado, reembolso)
     * - invoices table (Pendente, Pago, Cancelado, Reembolso)
     * - estimates table (pendente, aceito, recusado, expirado)
     */
    public function up(): void
    {
        $this->driver = DB::connection()->getDriverName();

        $this->convertExpenses();
        $this->convertInvoices();
        $this->convertEstimates();
    }

    /**
     * Convert expense statuses from Portuguese to English
     */
    private function convertExpenses(): void
    {
        // Prepare column for updates
        $this->prepareColumn('expenses', 'status');

        // Convert values
        $conversions = [
            'pendente' => 'pending',
            'pago' => 'paid',
            'cancelado' => 'canceled',
            'reembolso' => 'refund',
        ];

        foreach ($conversions as $old => $new) {
            DB::statement("UPDATE expenses SET status = '{$new}' WHERE status = '{$old}'");
        }

        // Finalize column
        if ($this->driver === 'mysql') {
            DB::statement("ALTER TABLE expenses MODIFY status ENUM('pending', 'paid', 'canceled', 'refund') DEFAULT 'pending'");
        } elseif ($this->driver === 'pgsql') {
            DB::statement("ALTER TABLE expenses ALTER COLUMN status SET DEFAULT 'pending'");
            DB::statement("ALTER TABLE expenses DROP CONSTRAINT IF EXISTS check_expense_status");
            DB::statement("ALTER TABLE expenses ADD CONSTRAINT check_expense_status CHECK (status IN ('pending', 'paid', 'canceled', 'refund'))");
        }
    }

    /**
     * Convert invoice statuses from Portuguese to English
     */
    private function convertInvoices(): void
    {
        // Prepare column for updates
        $this->prepareColumn('invoices', 'status');

        // Convert values (case-insensitive due to mixed case in existing data)
        DB::statement("UPDATE invoices SET status = 'pending' WHERE LOWER(status) = 'pendente'");
        DB::statement("UPDATE invoices SET status = 'paid' WHERE LOWER(status) = 'pago'");
        DB::statement("UPDATE invoices SET status = 'canceled' WHERE LOWER(status) = 'cancelado'");
        DB::statement("UPDATE invoices SET status = 'refund' WHERE LOWER(status) = 'reembolso'");

        // Finalize column
        if ($this->driver === 'mysql') {
            DB::statement("ALTER TABLE invoices MODIFY status VARCHAR(255) DEFAULT 'pending'");
        } elseif ($this->driver === 'pgsql') {
            DB::statement("ALTER TABLE invoices ALTER COLUMN status SET DEFAULT 'pending'");
            DB::statement("ALTER TABLE invoices DROP CONSTRAINT IF EXISTS check_invoice_status");
            DB::statement("ALTER TABLE invoices ADD CONSTRAINT check_invoice_status CHECK (status IN ('pending', 'paid', 'canceled', 'refund'))");
        }
    }

    /**
     * Convert estimate statuses from Portuguese to English
     */
    private function convertEstimates(): void
    {
        // Prepare column for updates
        $this->prepareColumn('estimates', 'status');

        // Convert values
        $conversions = [
            'pendente' => 'pending',
            'aceito' => 'accepted',
            'recusado' => 'rejected',
            'expirado' => 'expired',
            'draft' => 'pending', // Consolidate draft to pending
        ];

        foreach ($conversions as $old => $new) {
            DB::statement("UPDATE estimates SET status = '{$new}' WHERE LOWER(status) = '{$old}'");
        }

        // Finalize column
        if ($this->driver === 'mysql') {
            DB::statement("ALTER TABLE estimates MODIFY status VARCHAR(255) DEFAULT 'pending'");
        } elseif ($this->driver === 'pgsql') {
            DB::statement("ALTER TABLE estimates ALTER COLUMN status SET DEFAULT 'pending'");
            DB::statement("ALTER TABLE estimates DROP CONSTRAINT IF EXISTS check_estimate_status");
            DB::statement("ALTER TABLE estimates ADD CONSTRAINT check_estimate_status CHECK (status IN ('pending', 'accepted', 'rejected', 'expired'))");
        }
    }

    /**
     * Prepare a column to accept new values by widening it and dropping constraints
     */
    private function prepareColumn(string $table, string $column): void
    {
        if ($this->driver === 'mysql') {
            DB::statement("ALTER TABLE {$table} MODIFY {$column} VARCHAR(255)");
            
            // Drop any CHECK constraints
            try {
                DB::statement("ALTER TABLE {$table} DROP CHECK check_status_values");
            } catch (\Exception $e) {
            }
            try {
                DB::statement("ALTER TABLE {$table} DROP CONSTRAINT check_status_values");
            } catch (\Exception $e) {
            }
        } elseif ($this->driver === 'pgsql') {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE VARCHAR(255)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->driver = DB::connection()->getDriverName();

        $this->revertExpenses();
        $this->revertInvoices();
        $this->revertEstimates();
    }

    /**
     * Revert expense statuses to Portuguese
     */
    private function revertExpenses(): void
    {
        $reversions = [
            'pending' => 'pendente',
            'paid' => 'pago',
            'canceled' => 'cancelado',
            'refund' => 'reembolso',
        ];

        foreach ($reversions as $new => $old) {
            DB::statement("UPDATE expenses SET status = '{$old}' WHERE status = '{$new}'");
        }

        if ($this->driver === 'mysql') {
            DB::statement("ALTER TABLE expenses MODIFY status ENUM('pendente', 'pago', 'cancelado', 'reembolso') DEFAULT 'pendente'");
        } elseif ($this->driver === 'pgsql') {
            DB::statement("ALTER TABLE expenses ALTER COLUMN status SET DEFAULT 'pendente'");
            DB::statement("ALTER TABLE expenses DROP CONSTRAINT IF EXISTS check_expense_status");
            DB::statement("ALTER TABLE expenses ADD CONSTRAINT check_expense_status CHECK (status IN ('pendente', 'pago', 'cancelado', 'reembolso'))");
        }
    }

    /**
     * Revert invoice statuses to Portuguese
     */
    private function revertInvoices(): void
    {
        $reversions = [
            'pending' => 'Pendente',
            'paid' => 'Pago',
            'canceled' => 'Cancelado',
            'refund' => 'Reembolso',
        ];

        foreach ($reversions as $new => $old) {
            DB::statement("UPDATE invoices SET status = '{$old}' WHERE status = '{$new}'");
        }

        if ($this->driver === 'mysql') {
            DB::statement("ALTER TABLE invoices MODIFY status VARCHAR(255) DEFAULT 'Pendente'");
        } elseif ($this->driver === 'pgsql') {
            DB::statement("ALTER TABLE invoices ALTER COLUMN status SET DEFAULT 'Pendente'");
            DB::statement("ALTER TABLE invoices DROP CONSTRAINT IF EXISTS check_invoice_status");
        }
    }

    /**
     * Revert estimate statuses to Portuguese
     */
    private function revertEstimates(): void
    {
        $reversions = [
            'pending' => 'pendente',
            'accepted' => 'aceito',
            'rejected' => 'recusado',
            'expired' => 'expirado',
        ];

        foreach ($reversions as $new => $old) {
            DB::statement("UPDATE estimates SET status = '{$old}' WHERE status = '{$new}'");
        }

        if ($this->driver === 'mysql') {
            DB::statement("ALTER TABLE estimates MODIFY status VARCHAR(255) DEFAULT 'pendente'");
        } elseif ($this->driver === 'pgsql') {
            DB::statement("ALTER TABLE estimates ALTER COLUMN status SET DEFAULT 'pendente'");
        }
    }
};
