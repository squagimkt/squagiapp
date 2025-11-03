<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\GroupInvoice;

class ServiceCategoriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = [
            'Arte Digital',
            'Vídeo',
            'Gestão de Rede Social',
            'Hospedagem',
            'Logotipo',
            'Sistema CRM',
            'Sistema WhatsApp',
            'Tráfego Pago',
            'WordPress',
            'Sistemas',
        ];

        foreach ($names as $name) {
            GroupInvoice::firstOrCreate(
                ['name' => $name],
                ['description' => null]
            );
        }
    }
}
