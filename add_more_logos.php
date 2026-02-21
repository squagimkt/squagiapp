<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use App\Models\User;

try {
    echo "=== Criando 50 Logos adicionais para teste de paginação ===\n\n";

    // Pegar dados necessários
    $companies = Company::get();
    $admin = User::where('role', 'admin')->first();
    
    if (!$admin) {
        $admin = User::first();
    }

    if ($companies->isEmpty()) {
        echo "❌ Erro: Não há empresas cadastradas\n";
        exit(1);
    }

    $statuses = ['pending', 'in_progress', 'awaiting_review', 'rejected', 'completed'];
    $priorities = ['low', 'medium', 'high', 'urgent'];
    $descriptions = [
        'Logo para aplicativo mobile',
        'Redesign do logo da marca',
        'Logotipo para novo produto',
        'Logo para campanha especial',
        'Atualização do logo corporativo',
        'Logo animado para website',
        'Badge para rede social',
        'Monograma executivo',
        'Logo com mascote',
        'Identidade visual completa',
        'Logo para evento',
        'Símbolo da empresa',
        'Ícone para app',
        'Branding completo',
        'Logo para startup',
    ];

    $created = 0;

    for ($i = 0; $i < 50; $i++) {
        $company = $companies[$i % count($companies)];
        $status = $statuses[$i % count($statuses)];
        $priority = $priorities[$i % count($priorities)];
        $description = $descriptions[$i % count($descriptions)];

        // Criar Service
        $service = Service::create([
            'company_id' => $company->id,
            'user_id' => $admin->id,
            'collaborator_id' => null,
            'type' => 'logo',
            'status' => 'pending',
            'credits_spent' => 0,
        ]);

        // Criar ServiceLogo
        $serviceLogo = ServiceLogo::create([
            'service_id' => $service->id,
            'status' => $status,
            'priority' => $priority,
            'logo_elements' => $description . ' (#' . ($i + 1) . ')',
            'products_description' => 'Produto digital e físico',
            'long_term_goals' => 'Crescimento sustentável da marca',
            'logo_reason' => 'Modernização da identidade visual',
            'desired_feelings' => 'Profissionalismo, confiança, inovação',
            'main_competitors' => 'Concorrentes do mercado',
            'competitors_differentials' => 'Diferencial competitivo',
            'target_audience' => 'Público geral, 25-45 anos',
            'preferred_style' => 'Minimalista, moderno',
            'preferred_colors' => 'Azul, branco, cinza',
            'colors_to_avoid' => 'Fluorescentes, muito brilhante',
            'inspiring_logos' => 'Apple, Google, outros',
            'inspiring_logos_observations' => 'Simplicidade e elegância',
            'typography_style' => 'Sans-serif, moderno',
            'reference_file_path' => null,
        ]);

        if (($i + 1) % 10 === 0) {
            echo "✅ " . ($i + 1) . " logos criados...\n";
        }

        $created++;
    }

    echo "\n========================================\n";
    echo "✅ Total de 50 logos criados!\n";
    echo "========================================\n\n";

    // Exibir resumo
    echo "=== RESUMO TOTAL DOS LOGOS ===\n\n";
    
    $allLogos = ServiceLogo::with(['service.company'])->get();
    
    foreach ($statuses as $status) {
        $count = $allLogos->filter(function($logo) use ($status) {
            return $logo->status === $status;
        })->count();
        
        echo "Status '$status': " . $count . " logos\n";
    }
    
    echo "\nTotal geral: " . $allLogos->count() . " logos\n";
    echo "\n✅ Dados carregados com sucesso! Paginação ativada.\n";

} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
