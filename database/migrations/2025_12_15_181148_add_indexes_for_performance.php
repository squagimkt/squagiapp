<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds indexes to frequently queried columns to improve performance.
     */
    public function up(): void
    {
        // Invoices: frequently filtered by status, company_id, lead_id, date range
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasIndex('invoices', 'invoices_status_index')) {
                $table->index('status');
            }
            if (!Schema::hasIndex('invoices', 'invoices_company_id_index')) {
                $table->index('company_id');
            }
            if (!Schema::hasIndex('invoices', 'invoices_lead_id_index')) {
                $table->index('lead_id');
            }
            if (!Schema::hasIndex('invoices', 'invoices_created_at_index')) {
                $table->index('created_at');
            }
        });

        // Estimates: frequently filtered by status, company_id, lead_id
        Schema::table('estimates', function (Blueprint $table) {
            if (!Schema::hasIndex('estimates', 'estimates_status_index')) {
                $table->index('status');
            }
            if (!Schema::hasIndex('estimates', 'estimates_company_id_index')) {
                $table->index('company_id');
            }
            if (!Schema::hasIndex('estimates', 'estimates_lead_id_index')) {
                $table->index('lead_id');
            }
            if (!Schema::hasIndex('estimates', 'estimates_created_at_index')) {
                $table->index('created_at');
            }
        });

        // Expenses: frequently filtered by status, category_id, company_id
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasIndex('expenses', 'expenses_status_index')) {
                $table->index('status');
            }
            if (!Schema::hasIndex('expenses', 'expenses_category_id_index')) {
                $table->index('category_id');
            }
            if (!Schema::hasIndex('expenses', 'expenses_company_id_index')) {
                $table->index('company_id');
            }
        });

        // Leads: frequently filtered by stage_id, source_id, email
        Schema::table('leads', function (Blueprint $table) {
            if (!Schema::hasIndex('leads', 'leads_stage_id_index')) {
                $table->index('stage_id');
            }
            if (!Schema::hasIndex('leads', 'leads_source_id_index')) {
                $table->index('source_id');
            }
            if (!Schema::hasIndex('leads', 'leads_email_index')) {
                $table->index('email');
            }
            if (!Schema::hasIndex('leads', 'leads_company_id_index')) {
                $table->index('company_id');
            }
        });

        // Asaas: lookup by payment_id (already has index, skip)
        // Payment and invoice lookup are already indexed

        // CompanyUser: lookup by user_id, company_id
        Schema::table('company_users', function (Blueprint $table) {
            if (!Schema::hasIndex('company_users', 'company_users_user_id_index')) {
                $table->index('user_id');
            }
            if (!Schema::hasIndex('company_users', 'company_users_company_id_index')) {
                $table->index('company_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasIndex('invoices', 'invoices_status_index')) {
                $table->dropIndex('invoices_status_index');
            }
            if (Schema::hasIndex('invoices', 'invoices_company_id_index')) {
                $table->dropIndex('invoices_company_id_index');
            }
            if (Schema::hasIndex('invoices', 'invoices_lead_id_index')) {
                $table->dropIndex('invoices_lead_id_index');
            }
            if (Schema::hasIndex('invoices', 'invoices_created_at_index')) {
                $table->dropIndex('invoices_created_at_index');
            }
        });

        Schema::table('estimates', function (Blueprint $table) {
            if (Schema::hasIndex('estimates', 'estimates_status_index')) {
                $table->dropIndex('estimates_status_index');
            }
            if (Schema::hasIndex('estimates', 'estimates_company_id_index')) {
                $table->dropIndex('estimates_company_id_index');
            }
            if (Schema::hasIndex('estimates', 'estimates_lead_id_index')) {
                $table->dropIndex('estimates_lead_id_index');
            }
            if (Schema::hasIndex('estimates', 'estimates_created_at_index')) {
                $table->dropIndex('estimates_created_at_index');
            }
        });

        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasIndex('expenses', 'expenses_status_index')) {
                $table->dropIndex('expenses_status_index');
            }
            if (Schema::hasIndex('expenses', 'expenses_category_id_index')) {
                $table->dropIndex('expenses_category_id_index');
            }
            if (Schema::hasIndex('expenses', 'expenses_company_id_index')) {
                $table->dropIndex('expenses_company_id_index');
            }
        });

        Schema::table('leads', function (Blueprint $table) {
            if (Schema::hasIndex('leads', 'leads_stage_id_index')) {
                $table->dropIndex('leads_stage_id_index');
            }
            if (Schema::hasIndex('leads', 'leads_source_id_index')) {
                $table->dropIndex('leads_source_id_index');
            }
            if (Schema::hasIndex('leads', 'leads_email_index')) {
                $table->dropIndex('leads_email_index');
            }
            if (Schema::hasIndex('leads', 'leads_company_id_index')) {
                $table->dropIndex('leads_company_id_index');
            }
        });

        Schema::table('company_users', function (Blueprint $table) {
            if (Schema::hasIndex('company_users', 'company_users_user_id_index')) {
                $table->dropIndex('company_users_user_id_index');
            }
            if (Schema::hasIndex('company_users', 'company_users_company_id_index')) {
                $table->dropIndex('company_users_company_id_index');
            }
        });
    }
};