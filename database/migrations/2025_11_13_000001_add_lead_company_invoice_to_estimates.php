<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            // Relacionamentos
            if (!Schema::hasColumn('estimates', 'lead_id')) {
                $table->foreignId('lead_id')->nullable()->constrained('leads')->cascadeOnDelete();
                $table->index('lead_id');
            }
            // company_id já existe, apenas adicionar foreign key constraint
            if (!Schema::hasColumn('estimates', 'invoice_id')) {
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->cascadeOnDelete();
                $table->index('invoice_id');
            }
            
            // Auditoria de aceitação
            if (!Schema::hasColumn('estimates', 'accepted_at')) {
                $table->timestamp('accepted_at')->nullable();
            }
            if (!Schema::hasColumn('estimates', 'accepted_by_email')) {
                $table->string('accepted_by_email')->nullable();
            }
            
            // Soft delete
            if (!Schema::hasColumn('estimates', 'deleted_at')) {
                $table->softDeletes();
                $table->index('deleted_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->dropForeignIdFor('leads');
            if (Schema::hasColumn('estimates', 'invoice_id')) {
                $table->dropForeignIdFor('invoices');
            }
            $table->dropColumn(array_filter(['lead_id', 'invoice_id', 'accepted_at', 'accepted_by_email', 'deleted_at'], function($col) {
                return Schema::hasColumn('estimates', $col);
            }));
        });
    }
};
