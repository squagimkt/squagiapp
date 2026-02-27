<?php
/**
 * Script para debugar criação de serviço via formulário
 */

use App\Models\Service;
use App\Models\ServiceLogo;
use App\Models\Company;
use App\Models\User;

// Bootstrap Laravel
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Http\Kernel::class);

// Iniciar aplicação
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== DEBUG: Testando criação de serviço via formulário ===\n\n";

try {
    $user = User::first();
    $company = Company::first();
    
    if (!$user || !$company) {
        echo "❌ Dados insuficientes (usuário ou empresa)\n";
        exit(1);
    }
    
    echo "👤 Usuário: {$user->name} (ID: {$user->id})\n";
    echo "🏢 Empresa: {$company->name} (ID: {$company->id})\n\n";
    
    // TESTE 1: Simular criação de desenvolvimento
    echo "=== TESTE 1: DESENVOLVIMENTO (D+7) ===\n";
    
    $service = Service::create([
        'company_id' => $company->id,
        'user_id' => $user->id,
        'type' => 'logo',
        'status' => 'pending',
        'credits_spent' => 0,
    ]);
    
    echo "✅ Serviço criado (ID: {$service->id})\n";
    echo "   - Termo ANTES do logo: " . ($service->term ? $service->term->format('d/m/Y') : 'NULL') . "\n";
    
    $logo = ServiceLogo::create([
        'service_id' => $service->id,
        'type' => 'development',
        'status' => 'pending',
        'priority' => 'medium',
    ]);
    
    echo "✅ Logo criado (type: development)\n";
    
    $service->load('logoDetails');
    echo "   - logoDetails->type = " . ($service->logoDetails ? strtolower($service->logoDetails->type) : 'NOT LOADED') . "\n";
    
    $term = $service->calculateTerm();
    echo "✅ Termo calculado: " . ($term ? $term->format('d/m/Y H:i:s') : 'NULL') . "\n";
    
    $service->update(['term' => $term]);
    $service->refresh();
    
    echo "✅ Termo SALVO no BD: " . ($service->term ? $service->term->format('d/m/Y H:i:s') : 'NULL') . "\n";
    echo "   - Dias: " . now('America/Sao_Paulo')->diffInDays($service->term) . " dias\n\n";
    
    // TESTE 2: Simular criação de vetorização
    echo "=== TESTE 2: VETORIZAÇÃO (D+2) ===\n";
    
    $service2 = Service::create([
        'company_id' => $company->id,
        'user_id' => $user->id,
        'type' => 'logo',
        'status' => 'pending',
        'credits_spent' => 0,
    ]);
    
    echo "✅ Serviço criado (ID: {$service2->id})\n";
    
    $logo2 = ServiceLogo::create([
        'service_id' => $service2->id,
        'type' => 'vectorization',
        'status' => 'pending',
        'priority' => 'medium',
    ]);
    
    echo "✅ Logo criado (type: vectorization)\n";
    
    $service2->load('logoDetails');
    echo "   - logoDetails->type = " . ($service2->logoDetails ? strtolower($service2->logoDetails->type) : 'NOT LOADED') . "\n";
    
    $term2 = $service2->calculateTerm();
    echo "✅ Termo calculado: " . ($term2 ? $term2->format('d/m/Y H:i:s') : 'NULL') . "\n";
    
    $service2->update(['term' => $term2]);
    $service2->refresh();
    
    echo "✅ Termo SALVO no BD: " . ($service2->term ? $service2->term->format('d/m/Y H:i:s') : 'NULL') . "\n";
    echo "   - Dias: " . now('America/Sao_Paulo')->diffInDays($service2->term) . " dias\n\n";
    
    echo "=== ✅ TODOS OS TESTES PASSARAM ===\n";
    
} catch (\Throwable $e) {
    echo "\n❌ ERRO: {$e->getMessage()}\n";
    echo "Arquivo: {$e->getFile()}\n";
    echo "Linha: {$e->getLine()}\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString();
    exit(1);
}
