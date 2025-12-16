<?php

namespace Database\Seeders;

use App\Models\LeadStage;
use Illuminate\Database\Seeder;

class LeadStagesSeeder extends Seeder
{
    public function run(): void
    {
        $stages = [
            ['name' => 'Contato Inicial', 'position' => 1],
            ['name' => 'Demonstração', 'position' => 2],
            ['name' => 'Proposta', 'position' => 3],
            ['name' => 'Negociação', 'position' => 4],
            ['name' => 'Convertido', 'position' => 5],
            ['name' => 'Perdido', 'position' => 6],
        ];

        foreach ($stages as $stage) {
            LeadStage::firstOrCreate(['name' => $stage['name']], $stage);
        }
    }
}
