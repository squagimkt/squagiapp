<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        
        // Drop the existing trigger that prevents role changes
        DB::unprepared('DROP TRIGGER IF EXISTS users_role_immutable;');
        
        // First step: Add all new roles to the enum
        DB::statement("ALTER TABLE users CHANGE role role ENUM('admin', 'user', 'colab', 'designer', 'traffic_manager', 'developer', 'developer_wp', 'manager', 'financial', 'accounting', 'lawyer', 'seller') DEFAULT 'user'");
        
        // Update any old 'colab' values to 'designer' using raw UPDATE
        DB::statement("UPDATE users SET role = 'designer' WHERE role = 'colab'");
        
        // Now remove 'colab' from enum since nothing uses it anymore
        DB::statement("ALTER TABLE users CHANGE role role ENUM('admin', 'user', 'designer', 'traffic_manager', 'developer', 'developer_wp', 'manager', 'financial', 'accounting', 'lawyer', 'seller') DEFAULT 'user'");
        
        // Update company_users table role enum to include all collaborative roles
        DB::statement("ALTER TABLE company_users CHANGE role role ENUM('owner', 'member', 'viewer', 'colab', 'designer', 'traffic_manager', 'developer', 'developer_wp', 'manager', 'financial', 'accounting', 'lawyer', 'seller') DEFAULT 'member'");
        
        // Update any old 'colab' values to 'designer'
        DB::statement("UPDATE company_users SET role = 'designer' WHERE role = 'colab'");
        
        // Remove 'colab' from enum
        DB::statement("ALTER TABLE company_users CHANGE role role ENUM('owner', 'member', 'viewer', 'designer', 'traffic_manager', 'developer', 'developer_wp', 'manager', 'financial', 'accounting', 'lawyer', 'seller') DEFAULT 'member'");
        
        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rollback users table role enum
        DB::statement("ALTER TABLE users CHANGE role role ENUM('admin', 'user', 'colab') DEFAULT 'user'");
        
        // Rollback company_users table role enum
        DB::statement("ALTER TABLE company_users CHANGE role role ENUM('owner', 'member', 'viewer', 'colab') DEFAULT 'member'");
    }
};
