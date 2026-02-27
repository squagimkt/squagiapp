<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ServiceArtModel;

class ServiceArtModelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $models = [
            // Redes Sociais
            ['title' => 'Capa Página Facebook', 'unit' => 'px', 'width' => 1200, 'height' => 630],
            ['title' => 'Foto perfil WhatsApp', 'unit' => 'px', 'width' => 500, 'height' => 500],
            ['title' => 'Foto perfil Instagram', 'unit' => 'px', 'width' => 1080, 'height' => 1080],
            ['title' => 'Foto Perfil LinkedIn', 'unit' => 'px', 'width' => 400, 'height' => 400],
            
            // Vídeos
            ['title' => 'Capa Canal YouTube', 'unit' => 'px', 'width' => 2560, 'height' => 1440],
            ['title' => 'Capa para vídeo YouTube', 'unit' => 'px', 'width' => 1280, 'height' => 720],
            ['title' => 'Capa para Reels/TikTok', 'unit' => 'px', 'width' => 1080, 'height' => 1920],
            ['title' => 'Capa LinkedIn', 'unit' => 'px', 'width' => 1200, 'height' => 627],
            ['title' => 'Capa Twitter/X', 'unit' => 'px', 'width' => 1500, 'height' => 500],
            
            // Materiais Impressos
            ['title' => 'Cartão de Visita', 'unit' => 'cm', 'width' => 9, 'height' => 5],
            ['title' => 'Panfleto 10x15', 'unit' => 'cm', 'width' => 10, 'height' => 15],
            ['title' => 'Panfleto A4', 'unit' => 'cm', 'width' => 21, 'height' => 29.7],
            ['title' => 'Panfleto 15x15', 'unit' => 'cm', 'width' => 15, 'height' => 15],
        ];

        foreach ($models as $model) {
            ServiceArtModel::create($model);
        }
    }
}
