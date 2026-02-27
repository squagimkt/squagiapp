<?php

use App\Models\Service;
use App\Models\ServiceArt;
use App\Models\Company;
use App\Models\User;

// Buscar ou criar empresa e usuário
$company = Company::first();
if (!$company) {
    echo "❌ Nenhuma empresa encontrada. Crie uma empresa primeiro.\n";
    exit(1);
}

$user = User::first();
if (!$user) {
    echo "❌ Nenhum usuário encontrado. Crie um usuário primeiro.\n";
    exit(1);
}

echo "Criando artes de teste com company_id: {$company->id} | user_id: {$user->id}\n";
echo str_repeat("=", 80) . "\n\n";

$count = 0;

// ===== FEED =====
$artsFeeds = [
    [
        'title' => 'Post Instagram Feed - Produto',
        'type' => 'feed',
        'unit' => 'pixels',
        'width' => 1080,
        'height' => 1080,
        'priority' => 'high',
        'status' => 'pending',
        'description' => 'Arte para post de produto no Instagram. Cores vibrantes, com logo da marca no canto inferior direito.',
    ],
    [
        'title' => 'Feed Imobiliário - Apartamento',
        'type' => 'feed',
        'unit' => 'pixels',
        'width' => 1080,
        'height' => 1080,
        'priority' => 'medium',
        'status' => 'pending',
        'description' => 'Arte para divulgação de imóvel. Foto do apartamento com informações de preço e contato.',
    ],
];

foreach ($artsFeeds as $artData) {
    // Criar Service
    $service = Service::create([
        'company_id' => $company->id,
        'user_id' => $user->id,
        'type' => 'art',
        'status' => 'pending',
    ]);

    // Criar ServiceArt vinculado
    ServiceArt::create([
        'service_id' => $service->id,
        'title' => $artData['title'],
        'type' => $artData['type'],
        'unit' => $artData['unit'],
        'width' => $artData['width'],
        'height' => $artData['height'],
        'priority' => $artData['priority'],
        'status' => $artData['status'],
        'description' => $artData['description'],
    ]);

    $count++;
    echo "✓ Created: #{$service->id} - {$artData['title']} (Feed)\n";
}

// ===== STORY =====
$artsStories = [
    [
        'title' => 'Story Instagram - Promoção',
        'type' => 'story',
        'unit' => 'pixels',
        'width' => 1080,
        'height' => 1920,
        'priority' => 'urgent',
        'status' => 'pending',
        'description' => 'Story com efeito animado de desconto. Usar fonte grande e chamativa.',
    ],
    [
        'title' => 'Story - Call to Action',
        'type' => 'story',
        'unit' => 'pixels',
        'width' => 1080,
        'height' => 1920,
        'priority' => 'high',
        'status' => 'pending',
        'description' => 'Story com botão de "Saiba Mais" em destaque.',
    ],
];

foreach ($artsStories as $artData) {
    // Criar Service
    $service = Service::create([
        'company_id' => $company->id,
        'user_id' => $user->id,
        'type' => 'art',
        'status' => 'pending',
    ]);

    // Criar ServiceArt vinculado
    ServiceArt::create([
        'service_id' => $service->id,
        'title' => $artData['title'],
        'type' => $artData['type'],
        'unit' => $artData['unit'],
        'width' => $artData['width'],
        'height' => $artData['height'],
        'priority' => $artData['priority'],
        'status' => $artData['status'],
        'description' => $artData['description'],
    ]);

    $count++;
    echo "✓ Created: #{$service->id} - {$artData['title']} (Story)\n";
}

// ===== FEED / STORY =====
$artsFeedStory = [
    [
        'title' => 'Arte Dual - Feed e Story',
        'type' => 'feed_story',
        'unit' => 'pixels',
        'width' => 1080,
        'height' => 1080,
        'priority' => 'medium',
        'status' => 'pending',
        'description' => 'Arte que funciona tanto para feed quanto para story. Design adaptável.',
    ],
];

foreach ($artsFeedStory as $artData) {
    // Criar Service
    $service = Service::create([
        'company_id' => $company->id,
        'user_id' => $user->id,
        'type' => 'art',
        'status' => 'pending',
    ]);

    // Criar ServiceArt vinculado
    ServiceArt::create([
        'service_id' => $service->id,
        'title' => $artData['title'],
        'type' => $artData['type'],
        'unit' => $artData['unit'],
        'width' => $artData['width'],
        'height' => $artData['height'],
        'priority' => $artData['priority'],
        'status' => $artData['status'],
        'description' => $artData['description'],
    ]);

    $count++;
    echo "✓ Created: #{$service->id} - {$artData['title']} (Feed/Story)\n";
}

// ===== CUSTOM - SEM IMPRESSÃO GRÁFICA =====
$artsCustomNoQuestions = [
    [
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
        'title' => 'Template LinkedIn - Perfil',
        'type' => 'custom',
        'unit' => 'pixels',
        'width' => 1200,
        'height' => 627,
        'priority' => 'medium',
        'status' => 'pending',
        'description' => 'Template para LinkedIn. Deve conter dados da empresa e CTA.',
        'art_quantity' => 1,
        'for_graphic_printing' => false,
    ],
];

foreach ($artsCustomNoQuestions as $artData) {
    // Criar Service
    $service = Service::create([
        'company_id' => $company->id,
        'user_id' => $user->id,
        'type' => 'art',
        'status' => 'pending',
    ]);

    // Criar ServiceArt vinculado
    ServiceArt::create([
        'service_id' => $service->id,
        'title' => $artData['title'],
        'type' => $artData['type'],
        'unit' => $artData['unit'],
        'width' => $artData['width'],
        'height' => $artData['height'],
        'priority' => $artData['priority'],
        'status' => $artData['status'],
        'description' => $artData['description'],
        'art_quantity' => $artData['art_quantity'],
        'for_graphic_printing' => $artData['for_graphic_printing'],
    ]);

    $count++;
    echo "✓ Created: #{$service->id} - {$artData['title']} (Custom - Sem Impressão)\n";
}

// ===== CUSTOM - COM IMPRESSÃO GRÁFICA =====
$artsCustomWithPrinting = [
    [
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

foreach ($artsCustomWithPrinting as $artData) {
    // Criar Service
    $service = Service::create([
        'company_id' => $company->id,
        'user_id' => $user->id,
        'type' => 'art',
        'status' => 'pending',
    ]);

    // Criar ServiceArt vinculado
    ServiceArt::create([
        'service_id' => $service->id,
        'title' => $artData['title'],
        'type' => $artData['type'],
        'unit' => $artData['unit'],
        'width' => $artData['width'],
        'height' => $artData['height'],
        'priority' => $artData['priority'],
        'status' => $artData['status'],
        'description' => $artData['description'],
        'art_quantity' => $artData['art_quantity'],
        'for_graphic_printing' => $artData['for_graphic_printing'],
        'printing_type' => $artData['printing_type'],
    ]);

    $count++;
    echo "✓ Created: #{$service->id} - {$artData['title']} (Custom - Com Impressão)\n";
}

echo "\n" . str_repeat("=", 80) . "\n";
echo "✅ Total created: $count artes de teste\n";
echo "Acesse: http://localhost:8000/admin/arts para ver os dados\n";
