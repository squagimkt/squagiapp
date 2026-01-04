<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('estimates', function (Blueprint $table) {
            // Idempotency key: unique identifier for this estimate creation request
            // Frontend generates UUID, backend uses it to prevent duplicate creation
            $table->string('idempotency_key')->nullable()->after('hash')->unique();
            
            // Lock timestamp: used for pessimistic locking during creation
            // Prevents race conditions when multiple requests arrive simultaneously
            $table->timestamp('idempotency_lock_at')->nullable()->after('idempotency_key');
            
            // Index for fast lookups during duplicate detection
            $table->index(['idempotency_key', 'idempotency_lock_at']);
        });
    }

    public function down()
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->dropIndex(['idempotency_key', 'idempotency_lock_at']);
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['idempotency_key', 'idempotency_lock_at']);
        });
    }
};
