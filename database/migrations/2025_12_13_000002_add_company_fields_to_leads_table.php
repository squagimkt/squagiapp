<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Drop old foreign keys if they exist
            if (Schema::hasColumn('leads', 'user_id')) {
                try {
                    $table->dropForeign(['user_id']);
                } catch (\Exception $e) {}
                $table->dropColumn('user_id');
            }
            
            if (Schema::hasColumn('leads', 'company_id')) {
                try {
                    $table->dropForeign(['company_id']);
                } catch (\Exception $e) {}
                $table->dropColumn('company_id');
            }
        });

        Schema::table('leads', function (Blueprint $table) {
            // Add phone column if doesn't exist
            if (!Schema::hasColumn('leads', 'phone')) {
                $table->string('phone')->nullable()->after('email');
            }
            
            // Company information fields - only add if they don't exist
            if (!Schema::hasColumn('leads', 'company_name')) {
                $table->string('company_name')->nullable();
            }
            if (!Schema::hasColumn('leads', 'company_document')) {
                $table->string('company_document')->nullable();
            }
            if (!Schema::hasColumn('leads', 'company_email')) {
                $table->string('company_email')->nullable();
            }
            if (!Schema::hasColumn('leads', 'company_phone')) {
                $table->string('company_phone')->nullable();
            }
            if (!Schema::hasColumn('leads', 'company_niche')) {
                $table->string('company_niche')->nullable();
            }
            if (!Schema::hasColumn('leads', 'company_country')) {
                $table->string('company_country')->default('Brazil');
            }
            if (!Schema::hasColumn('leads', 'company_state')) {
                $table->string('company_state')->nullable();
            }
            if (!Schema::hasColumn('leads', 'company_city')) {
                $table->string('company_city')->nullable();
            }
            
            // Status tracking - only add if they don't exist
            if (!Schema::hasColumn('leads', 'full_data_filled')) {
                $table->boolean('full_data_filled')->default(false);
            }
            if (!Schema::hasColumn('leads', 'accepted_at')) {
                $table->timestamp('accepted_at')->nullable();
            }
            if (!Schema::hasColumn('leads', 'converted_to_customer')) {
                $table->boolean('converted_to_customer')->default(false);
            }
        });

        // Add index
        Schema::table('leads', function (Blueprint $table) {
            try {
                $table->index(['full_data_filled', 'converted_to_customer']);
            } catch (\Exception $e) {}
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['full_data_filled', 'converted_to_customer']);
            $table->dropColumn([
                'phone',
                'company_name',
                'company_document',
                'company_email',
                'company_phone',
                'company_niche',
                'company_country',
                'company_state',
                'company_city',
                'full_data_filled',
                'accepted_at',
                'converted_to_customer'
            ]);
        });
    }
};
