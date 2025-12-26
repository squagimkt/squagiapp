<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Remove webhook events table and events column from webhooks
     * Webhook agora é global e não precisa de eventos específicos
     */
    public function up(): void
    {
        // Drop webhook_events table
        Schema::dropIfExists('webhook_events');

        // Remove events column from webhooks table
        if (Schema::hasTable('webhooks') && Schema::hasColumn('webhooks', 'events')) {
            Schema::table('webhooks', function (Blueprint $table) {
                $table->dropColumn('events');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This is a destructive migration, cannot be easily reversed
        // The webhook_events table and events column are removed permanently
    }
};
