<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // User created from this lead
            $table->foreignId('user_id')->nullable()->after('email')->constrained('users')->cascadeOnDelete();
            
            // Company created from this lead
            $table->foreignId('company_id')->nullable()->after('user_id')->constrained('companies')->cascadeOnDelete();
            
            // Flag to check if all required data is filled (name, email, company info)
            $table->boolean('full_data_filled')->default(false)->after('company_id');
            
            // Timestamp when lead accepted an estimate
            $table->timestamp('accepted_at')->nullable()->after('full_data_filled');
            
            // Flag to track if lead has been converted to customer
            $table->boolean('converted_to_customer')->default(false)->after('accepted_at');
            
            $table->index(['user_id', 'company_id', 'full_data_filled']);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'company_id', 'full_data_filled']);
            $table->dropForeignIdFor('users');
            $table->dropForeignIdFor('companies');
            $table->dropColumn(['user_id', 'company_id', 'full_data_filled', 'accepted_at', 'converted_to_customer']);
        });
    }
};
