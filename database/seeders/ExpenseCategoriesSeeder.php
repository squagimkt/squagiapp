<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExpenseCategoriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ensure table exists before seeding
        if (!Schema::hasTable('expense_categories')) {
            $this->command->info('Table expense_categories does not exist. Skipping seeder.');
            return;
        }

        // Disable foreign key checks to allow truncate
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        
        // Clear existing categories to avoid duplicates
        DB::table('expense_categories')->truncate();
        
        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $categories = [
            'Colaborador',
            'Designer',
            'VPS',
            'Hospedagem',
            'Contabilidade',
            'Transporte',
            'Aluguel',
            'Combustível',
            'Tráfego pago',
            'Arte',
            'Vídeo',
            'Serviços',
            'Material de Escritório',
            'Assinaturas',
            'Reembolsos',
        ];

        $now = now();
        $rows = array_map(function ($name) use ($now) {
            return [
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $categories);

        DB::table('expense_categories')->insert($rows);

        $this->command->info('✅ Seeded ' . count($rows) . ' unique expense categories');
    }
}
