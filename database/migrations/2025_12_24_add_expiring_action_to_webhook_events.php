<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Modify the enum to include 'expiring' if table exists
        if (Schema::hasTable('webhook_events')) {
            Schema::table('webhook_events', function (Blueprint $table) {
                $table->enum('action', ['created', 'updated', 'deleted', 'status_changed', 'payment_received', 'rejected', 'failed', 'refunded', 'expiring'])
                    ->comment('Tipo de ação')
                    ->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert enum to original values
        if (Schema::hasTable('webhook_events')) {
            Schema::table('webhook_events', function (Blueprint $table) {
                $table->enum('action', ['created', 'updated', 'deleted', 'status_changed', 'payment_received', 'rejected', 'failed', 'refunded'])
                    ->comment('Tipo de ação')
                    ->change();
            });
        }
    }
};
