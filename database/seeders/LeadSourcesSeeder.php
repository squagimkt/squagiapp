<?php

namespace Database\Seeders;

use App\Models\LeadSource;
use Illuminate\Database\Seeder;

class LeadSourcesSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            ['name' => 'Google ADS', 'position' => 1],
            ['name' => 'Meta ADS', 'position' => 2],
            ['name' => 'blog', 'position' => 3],
            ['name' => 'Extrator', 'position' => 4],
            ['name' => 'Indicação', 'position' => 5],
            ['name' => 'Remarketing', 'position' => 6],
            ['name' => 'Site', 'position' => 7],
            ['name' => 'Site cliente', 'position' => 8],
            ['name' => '99 Feelas', 'position' => 9],
            ['name' => 'GetNinjas', 'position' => 10],
            ['name' => 'workana', 'position' => 11],
        ];

        foreach ($sources as $source) {
            LeadSource::firstOrCreate(['name' => $source['name']], $source);
        }
    }
}
