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
     * Migra faturas existentes que têm company_id mas não têm user_company_id
     * para usar a mesma company como pagadora (clientCompany).
     * 
     * Isso garante que faturas legadas funcionem com o novo sistema que
     * diferencia entre empresa emitente (company_id) e pagadora (user_company_id).
     */
    public function up(): void
    {
        // Para todas as faturas que têm company_id mas NÃO têm user_company_id,
        // usar a company como pagadora também
        DB::table('invoices')
            ->whereNotNull('company_id')
            ->whereNull('user_company_id')
            ->update([
                'user_company_id' => DB::raw('company_id'),
                'updated_at' => now(),
            ]);

        // Log do resultado
        $count = DB::table('invoices')
            ->whereNotNull('company_id')
            ->whereNotNull('user_company_id')
            ->count();
        
        echo "\n✅ Migração concluída: {$count} faturas agora têm user_company_id preenchido.\n";
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restaurar user_company_id para null (reverter a migração)
        // Nota: Isso desfaz a migração, não é recomendado em produção
        DB::table('invoices')
            ->whereColumn('user_company_id', '=', 'company_id')
            ->update([
                'user_company_id' => null,
                'updated_at' => now(),
            ]);
        
        echo "\n↩️  Migração revertida.\n";
    }
};
