<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use App\Models\User;

try {
    echo "=== Criando múltiplos Logos para teste ===\n\n";

    // Pegar dados necessários
    $companies = Company::limit(3)->get();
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
    ];

    $created = 0;

    foreach ($statuses as $statusIndex => $status) {
        foreach ($priorities as $priorityIndex => $priority) {
            $company = $companies[$statusIndex % count($companies)];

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
                'logo_elements' => $descriptions[($statusIndex + $priorityIndex) % count($descriptions)],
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

            echo "✅ Logo criado:\n";
            echo "   Service ID: " . $service->id . "\n";
            echo "   Empresa: " . $company->name . "\n";
            echo "   Status: " . $status . "\n";
            echo "   Priority: " . $priority . "\n";
            echo "   ServiceLogo ID: " . $serviceLogo->id . "\n\n";

            $created++;
        }
    }

    echo "========================================\n";
    echo "✅ Total de logos criados: " . $created . "\n";
    echo "========================================\n\n";

    // Exibir resumo
    echo "=== RESUMO DOS LOGOS CRIADOS ===\n\n";
    
    $allLogos = ServiceLogo::with(['service.company'])->orderBy('status')->get();
    
    foreach ($statuses as $status) {
        $count = $allLogos->filter(function($logo) use ($status) {
            return $logo->status === $status;
        })->count();
        
        echo "Status '$status': " . $count . " logos\n";
    }

    echo "\n✅ Dados carregados com sucesso!\n";

} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
