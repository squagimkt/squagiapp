<?php

// Script para criar artes de teste via PHP
// Executar com: php artisan tinker < scripts/create_test_arts.php

use App\Models\Service;
use App\Models\ServiceArt;
use App\Models\Company;
use App\Models\User;

// Buscar um serviço com type='art', se não existir, criar um
$service = Service::where('type', 'art')->first();

if (!$service) {
    echo "⚠️  Nenhum serviço do tipo 'art' encontrado. Criando um novo...\n";
    
    // Buscar primeira empresa
    $company = Company::first();
    if (!$company) {
        echo "❌ Nenhuma empresa encontrada. Crie uma empresa primeiro.\n";
        exit(1);
    }
    
    // Buscar primeiro usuário para ser o criador
    $user = User::first();
    if (!$user) {
        echo "❌ Nenhum usuário encontrado. Crie um usuário primeiro.\n";
        exit(1);
    }
    
    // Criar um serviço do tipo 'art'
    $service = Service::create([
        'company_id' => $company->id,
        'user_id' => $user->id,
        'type' => 'art',
        'description' => 'Serviço de teste para artes',
        'status' => 'pending',
    ]);
    
    echo "✓ Serviço de arte criado com ID: {$service->id}\n";
}

// Array com dados de teste
$artsData = [
    // ===== FEED =====
    [
        'service_id' => $service->id,
        'title' => 'Post Instagram Feed - Produto',
        'type' => 'feed',
        'unit' => 'pixels',
        'width' => 1080,
        'height' => 1080,
        'priority' => 'high',
        'status' => 'pending',
        'description' => 'Arte para post de produto no Instagram. Cores vibrantes, com logo da marca no canto inferior direito.',
        'description_feed' => 'Conheça nosso novo produto! 🚀 Qualidade premium com preço acessível. #ExclusivoAgora',
        'for_graphic_printing' => false,
    ],
    [
        'service_id' => $service->id,
        'title' => 'Feed Imobiliário - Apartamento',
        'type' => 'feed',
        'unit' => 'pixels',
        'width' => 1080,
        'height' => 1080,
        'priority' => 'medium',
        'status' => 'pending',
        'description' => 'Arte para divulgação de imóvel. Foto do apartamento com informações de preço e contato.',
        'description_feed' => 'Oportunidade! Apartamento no melhor bairro da cidade. Entre em contato para mais informações.',
        'for_graphic_printing' => false,
    ],

    // ===== STORY =====
    [
        'service_id' => $service->id,
        'title' => 'Story Instagram - Promoção',
        'type' => 'story',
        'unit' => 'pixels',
        'width' => 1080,
        'height' => 1920,
        'priority' => 'urgent',
        'status' => 'pending',
        'description' => 'Story com efeito animado de desconto. Usar fonte grande e chamativa.',
        'for_graphic_printing' => false,
    ],
    [
        'service_id' => $service->id,
        'title' => 'Story - Call to Action',
        'type' => 'story',
        'unit' => 'pixels',
        'width' => 1080,
        'height' => 1920,
        'priority' => 'high',
        'status' => 'pending',
        'description' => 'Story com botão de "Saiba Mais" em destaque.',
        'for_graphic_printing' => false,
    ],

    // ===== FEED / STORY =====
    [
        'service_id' => $service->id,
        'title' => 'Arte Dual - Feed e Story',
        'type' => 'feed_story',
        'unit' => 'pixels',
        'width' => 1080,
        'height' => 1080,
        'priority' => 'medium',
        'status' => 'pending',
        'description' => 'Arte que funciona tanto para feed quanto para story. Design adaptável.',
        'description_feed' => 'Acompanhe nossa campanha 2026!',
        'for_graphic_printing' => false,
    ],

    // ===== PERSONALIZADO - SEM IMPRESSÃO GRÁFICA =====
    [
        'service_id' => $service->id,
        'title' => 'Banner Web - Homepage',
        'type' => 'custom',
        'unit' => 'pixels',
        'width' => 1920,
        'height' => 600,
        'priority' => 'high',
        'status' => 'pending',
        'description' => 'Banner para slider da homepage. Deve conter logo, texto principal e CTA.',
        'art_quantity' => 1,
        'for_graphic_printing' => false,
    ],
    [
        'service_id' => $service->id,
        'title' => 'E-mail Marketing',
        'type' => 'custom',
        'unit' => 'pixels',
        'width' => 600,
        'height' => 800,
        'priority' => 'medium',
        'status' => 'pending',
        'description' => 'Template para campanha de e-mail. Header com logo e corpo com conteúdo promocional.',
        'art_quantity' => 1,
        'for_graphic_printing' => false,
    ],

    // ===== PERSONALIZADO - COM IMPRESSÃO GRÁFICA =====
    [
        'service_id' => $service->id,
        'title' => 'Cartão de Visita - Frente e Verso Colorido',
        'type' => 'custom',
        'unit' => 'centimeters',
        'width' => 9,
        'height' => 5,
        'priority' => 'medium',
        'status' => 'pending',
        'description' => 'Cartão de visita com branding completo. Frente com dados de contato, verso com descrição da empresa.',
        'art_quantity' => 2,
        'for_graphic_printing' => true,
        'printing_type' => '4x4',
    ],
    [
        'service_id' => $service->id,
        'title' => 'Cartão - Frente Color / Verso P&B',
        'type' => 'custom',
        'unit' => 'centimeters',
        'width' => 9,
        'height' => 5,
        'priority' => 'low',
        'status' => 'pending',
        'description' => 'Cartão com frente em cores e verso em preto e branco.',
        'art_quantity' => 2,
        'for_graphic_printing' => true,
        'printing_type' => '4x1',
    ],
    [
        'service_id' => $service->id,
        'title' => 'Cartão - Frente Colorida / Verso Branco',
        'type' => 'custom',
        'unit' => 'centimeters',
        'width' => 9,
        'height' => 5,
        'priority' => 'low',
        'status' => 'pending',
        'description' => 'Cartão com apenas frente impressa em cores.',
        'art_quantity' => 2,
        'for_graphic_printing' => true,
        'printing_type' => '4x0',
    ],
    [
        'service_id' => $service->id,
        'title' => 'Cartão - Frente e Verso P&B',
        'type' => 'custom',
        'unit' => 'centimeters',
        'width' => 9,
        'height' => 5,
        'priority' => 'low',
        'status' => 'pending',
        'description' => 'Cartão econômico em preto e branco nos dois lados.',
        'art_quantity' => 2,
        'for_graphic_printing' => true,
        'printing_type' => '1x1',
    ],
    [
        'service_id' => $service->id,
        'title' => 'Flyer A4 - Colorido',
        'type' => 'custom',
        'unit' => 'centimeters',
        'width' => 21,
        'height' => 29.7,
        'priority' => 'high',
        'status' => 'pending',
        'description' => 'Flyer A4 para divulgação de evento. Design chamativo com múltiplas seções.',
        'art_quantity' => 1,
        'for_graphic_printing' => true,
        'printing_type' => '4',
    ],
    [
        'service_id' => $service->id,
        'title' => 'Flyer A4 - Preto e Branco',
        'type' => 'custom',
        'unit' => 'centimeters',
        'width' => 21,
        'height' => 29.7,
        'priority' => 'medium',
        'status' => 'pending',
        'description' => 'Flyer A4 em preto e branco para distribuição.',
        'art_quantity' => 1,
        'for_graphic_printing' => true,
        'printing_type' => '1',
    ],
    [
        'service_id' => $service->id,
        'title' => 'Brochura 3 Dobras - Colorida',
        'type' => 'custom',
        'unit' => 'centimeters',
        'width' => 21,
        'height' => 29.7,
        'priority' => 'high',
        'status' => 'pending',
        'description' => 'Brochura com 3 dobras. Total de 6 páginas (frente e verso com dobras).',
        'art_quantity' => 6,
        'for_graphic_printing' => true,
        'printing_type' => '4x4',
    ],
    [
        'service_id' => $service->id,
        'title' => 'Envelope Timbrado - Colorido',
        'type' => 'custom',
        'unit' => 'centimeters',
        'width' => 22.9,
        'height' => 16.2,
        'priority' => 'medium',
        'status' => 'pending',
        'description' => 'Envelope com logo e informações da empresa impressas em cores.',
        'art_quantity' => 1,
        'for_graphic_printing' => true,
        'printing_type' => '4',
    ],
    [
        'service_id' => $service->id,
        'title' => 'Adesivo Retangular',
        'type' => 'custom',
        'unit' => 'centimeters',
        'width' => 10,
        'height' => 5,
        'priority' => 'low',
        'status' => 'pending',
        'description' => 'Adesivo retangular para branding. Resistente à água.',
        'art_quantity' => 100,
        'for_graphic_printing' => true,
        'printing_type' => '4',
    ],
];

// Criar as artes
$created = 0;
foreach ($artsData as $art) {
    try {
        ServiceArt::create($art);
        $created++;
    } catch (\Exception $e) {
        echo "❌ Erro ao criar arte '{$art['title']}': " . $e->getMessage() . "\n";
    }
}

echo "✓ {$created} artes de teste criadas com sucesso!\n";
echo "\nResumo:\n";
echo "  - Feed: 2\n";
echo "  - Story: 2\n";
echo "  - Feed/Story: 1\n";
echo "  - Personalizado (sem impressão): 2\n";
echo "  - Personalizado (com impressão): 9\n";
echo "  - Total: {$created}\n";
